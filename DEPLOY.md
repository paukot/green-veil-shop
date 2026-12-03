# Deploying Green Veil

Production is one Linux server running Docker Compose. Cloudflare sits in front of it.

```
Cloudflare (Full strict) ──> Caddy :PUBLIC_PORT (origin certificate)
                               └─> app       FrankenPHP, migrations on start
                                   worker    queue:work
                                   scheduler schedule:work
                                   ssr       Inertia SSR (Node)
                                   mysql 8.4, redis 8   (data in Docker volumes)
```

GitHub Actions tests every push to `master`. It builds the image once and pushes it to GHCR as `ghcr.io/<owner>/<repo>:<commit sha>`. Only then does it SSH into the server and run `./deploy.sh`. The server pulls that exact image, so production always runs the build that passed the tests.

## Day to day

| Task                                  | Command                                                                                           |
| :------------------------------------ | :------------------------------------------------------------------------------------------------ |
| Deploy the latest `master`            | push to `master` (CI) or `DEPLOY_BRANCH=master ./deploy.sh`                                       |
| Deploy another branch                 | `DEPLOY_BRANCH=my-branch ./deploy.sh` (needs a CI image for that commit; CI pushes `master` only) |
| See what runs                         | `./deploy.sh status`                                                                              |
| Follow logs                           | `./deploy.sh logs`                                                                                |
| Back up now (MySQL + uploaded images) | `./deploy.sh backup`                                                                              |
| Copy backups to your machine          | `./deploy.sh pull-backups`                                                                        |
| Restore the database                  | `./deploy.sh restore backups/db-<STAMP>-<label>.sql.gz`                                           |
| Restore uploaded images               | `./deploy.sh restore backups/files-<STAMP>-<label>.tar.gz`                                        |
| Run an artisan command                | `ssh ... 'cd /var/www/green-veil-cosmetic-shop && docker compose exec app php artisan <command>'` |

Every deploy takes a backup first. A restore also takes a safety backup first. It then stops the shop, loads the dump into MySQL (the dump drops and recreates the tables) and starts everything again. If the load fails, the stack is started again and the safety backup stays in `backups/`.

## First-time setup

### 1. The server

- A Linux host with Docker Engine and the Compose v2 plugin, `git`, `flock` and `openssl`.
- A `deploy` user in the `docker` group that you can reach over SSH with a key.
- Any port you like for the public proxy (`DEPLOY_PUBLIC_PORT`, default 8443). KVM hosts often expose only high ports. Cloudflare reaches the server on that port.

### 2. Cloudflare

1. Add a DNS record for a one-level subdomain (for example `shop.example.com`), proxied (orange cloud). The free certificate doesn't cover `www.shop.example.com`.
2. Under **SSL/TLS**, set the mode to **Full (strict)** and create an **Origin Certificate** for the hostname. Save it as `origin.pem` and `origin.key`.
3. If the proxy port isn't 443, add an **Origin Rule** for that hostname that rewrites the destination port to `DEPLOY_PUBLIC_PORT`.

Caddy accepts the visitor address only from Cloudflare's published IP ranges ([`docker/caddy/Caddyfile`](docker/caddy/Caddyfile)). Refresh the list when Cloudflare changes them.

### 3. First deploy from your machine

```bash
cp .deploy.env.example .deploy.env      # fill in host, SSH port, user, path, DEPLOY_APP_URL
ssh-keyscan -p <port> <host> >> ~/.ssh/known_hosts
DEPLOY_REPO_URL=https://github.com/<owner>/<repo>.git ./deploy.sh cert origin.pem origin.key
./deploy.sh
```

The first run clones the repository and creates the server's `.env` from [`.env.docker.example`](.env.docker.example), with a fresh `APP_KEY`, database passwords and Redis password. It then starts the stack and runs the migrations. After that, nothing ever rewrites `.env`, because it holds the `APP_KEY`.

### 4. Finish the server's `.env`

Edit `/var/www/green-veil-cosmetic-shop/.env` on the server:

| Key                                       | Value                                                                                          |
| ----------------------------------------- | ---------------------------------------------------------------------------------------------- |
| `APP_IMAGE`                               | `ghcr.io/<owner>/<repo>` (lowercase). Without it, every deploy builds the image on the server. |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD`           | The super admin. If the password is empty, the seeder generates one and prints it once.        |
| `DEMO_ADMIN_EMAIL`, `DEMO_ADMIN_PASSWORD` | The public demo admin shown in the README.                                                     |
| `APP_DEMO_MODE`, `DEMO_RESET_AT`          | `true` turns on the demo notice, the test-card hint and the nightly reset (time in UTC).       |
| `STRIPE_SECRET`                           | Test-mode secret key for the demo.                                                             |
| `STRIPE_WEBHOOK_SECRET`                   | From the webhook endpoint below.                                                               |

If the GHCR package is private, run `docker login ghcr.io` on the server once, with a token that has `read:packages`. You can also make the package public.

Then seed the shop once and redeploy so the containers pick up the new `.env`:

```bash
ssh ... 'cd /var/www/green-veil-cosmetic-shop && docker compose exec app php artisan db:seed --force'
./deploy.sh
```

### 5. Stripe

In the Stripe dashboard (test mode), add a webhook endpoint at `https://<your host>/stripe/webhook` with these events:

`checkout.session.completed`, `checkout.session.async_payment_succeeded`, `checkout.session.async_payment_failed`, `checkout.session.expired`, `payment_intent.succeeded`, `payment_intent.payment_failed`, `charge.succeeded`, `charge.refunded`

Copy its signing secret into `STRIPE_WEBHOOK_SECRET`.

### 6. Deploying from CI

In the repository settings, create an environment named **`production`**. You can make it require a reviewer before each deploy.

| Kind     | Name                  | Value                                                                            |
| -------- | --------------------- | -------------------------------------------------------------------------------- |
| Secret   | `SSH_HOST`            | Server address                                                                   |
| Secret   | `SSH_USER`            | `deploy`                                                                         |
| Secret   | `SSH_KEY`             | Private key of a deploy key, used only for this                                  |
| Secret   | `SSH_KNOWN_HOSTS`     | Output of `ssh-keyscan -p <port> <host>`                                         |
| Variable | `SSH_PORT`            | SSH port (a secret of the same name also works)                                  |
| Variable | `DEPLOY_PATH`         | `/var/www/green-veil-cosmetic-shop` (a secret also works)                        |
| Variable | `DEPLOY_APP_URL`      | `https://shop.example.com`: the environment link and the post-deploy `/up` check |
| Variable | `DEPLOY_PUBLIC_PORT`  | The proxy port, if it isn't 8443                                                 |
| Variable | `APP_NAME` (optional) | Name baked into the frontend build, default "Green Veil"                         |

The workflow pushes to GHCR with its own `GITHUB_TOKEN`, so no registry secret is needed. Pushes to `master` deploy automatically. You can also run the workflow by hand and untick **deploy** to only run the checks.

## Rolling back

GHCR keeps every commit's image, and the server keeps the last few. To run an earlier build:

```bash
ssh ... 'cd /var/www/green-veil-cosmetic-shop && APP_TAG=<older commit sha> bash docker/remote-deploy.sh deploy'
```

A rollback never undoes migrations. If the newer release changed the schema in a way the old code can't read, restore the database backup taken just before that deploy (`backups/db-<STAMP>-pre-deploy.sql.gz`).

To deploy a commit CI never built (another branch, say), check it out on the server and build the image there: `bash docker/remote-deploy.sh deploy --build`.

## Scheduled work

The `scheduler` container runs [`routes/console.php`](routes/console.php):

| When                     | What                                                                                               |
| ------------------------ | -------------------------------------------------------------------------------------------------- |
| Every 15 minutes         | `orders:sweep-stale`: expire unpaid orders and put their stock back                                |
| Every minute (Pulse on)  | `pulse:check --once`: server CPU, memory and disk for Pulse                                        |
| Daily                    | Prune handled Stripe events, failed jobs older than 14 days, read notifications older than 90 days |
| Daily at `DEMO_RESET_AT` | `app:demo-reset` (demo mode only): empty the tables and seed them again                            |

## Backups

Each deploy backs up MySQL and the uploaded images to `backups/` on the server. The newest 30 of each are kept (`KEEP`). For a nightly backup too, add this to the deploy user's crontab:

```
0 3 * * * cd /var/www/green-veil-cosmetic-shop && ./backup.sh >> backups/cron.log 2>&1
```

These backups live on the same disk as the data. Copy them off the server regularly, with `./deploy.sh pull-backups` from your machine or a sync to object storage, so that losing the server doesn't lose the shop.
