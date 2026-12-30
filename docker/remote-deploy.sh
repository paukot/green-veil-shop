#!/usr/bin/env bash
#
# Server-side half of deploy.sh. Runs inside the git checkout on the server
# (deploy.sh has already moved it to the latest commit of the branch).
#
#   remote-deploy.sh deploy [--app-url URL] [--public-port N] [--build]
#                                     back up, pull the image, restart (migrations run on start)
#   remote-deploy.sh backup           MySQL dump + uploaded images into backups/
#   remote-deploy.sh restore FILE     restore backups/db-*.sql.gz or backups/files-*.tar.gz
#   remote-deploy.sh status           docker compose ps
#   remote-deploy.sh logs             follow container logs
#
# Image source. With APP_IMAGE set in .env (e.g. ghcr.io/<owner>/<repo>), a deploy
# pulls ${APP_IMAGE}:${APP_TAG}: the image CI built and tested for this commit.
# APP_TAG defaults to the commit this checkout is on (override it in the
# environment to roll back to an earlier image). Fallback: without APP_IMAGE, or
# with --build, the image is built here from the Dockerfile, as before.
# A private GHCR package needs a one-time `docker login ghcr.io` on the server.
#
# The data (MySQL, Redis and uploaded images) lives in Docker volumes
# (`mysql_data`, `redis_data`, `storage`). A deploy never touches them: it only
# replaces containers and images. Never run `docker compose down -v` or
# `docker volume rm` here.

set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."

KEEP=${KEEP:-30}

die() {
    printf 'remote-deploy: %s\n' "$*" >&2
    exit 1
}

info() {
    printf '  -> %s\n' "$*"
}

mode=${1:-deploy}
[[ $# -eq 0 ]] || shift

app_url=
public_port=
force_build=0
restore_file=
if [[ $mode == restore ]]; then
    restore_file=${1:?restore needs a backups/ file}
    shift
fi
while (($#)); do
    case $1 in
        --app-url)
            app_url=${2:?--app-url needs a value}
            shift
            ;;
        --public-port)
            public_port=${2:?--public-port needs a value}
            shift
            ;;
        --build) force_build=1 ;;
        *) die "unknown argument: $1" ;;
    esac
    shift
done

[[ -z $app_url || $app_url =~ ^https?://[A-Za-z0-9._:/-]+$ ]] || die "invalid --app-url: $app_url"
[[ -z $public_port || $public_port =~ ^[0-9]{1,5}$ ]] || die "invalid --public-port: $public_port"

COMPOSE=(docker compose)

require_docker() {
    docker compose version >/dev/null 2>&1 \
        || die 'Docker Compose v2 is required and this user must be able to run docker (docker group).'
}

take_lock() {
    command -v flock >/dev/null 2>&1 || die 'flock (util-linux) is required'
    exec 9>.deploy.lock
    flock -n 9 || die 'another deploy is already running'
}

# Reads KEY from .env (last assignment wins, surrounding quotes removed).
env_value() {
    local value
    value=$(grep -E "^$1=" .env 2>/dev/null | tail -1 | cut -d= -f2-) || true
    value=${value#\"}
    value=${value%\"}
    printf '%s' "$value"
}

# Decides where the app image comes from and exports what compose.yaml needs
# (APP_IMAGE / APP_TAG), so every mode (deploy, restore, status) resolves the same
# image. Sets image_source to "registry" or "build".
image_source=build
resolve_image() {
    APP_IMAGE=${APP_IMAGE:-$(env_value APP_IMAGE)}
    if [[ -n $APP_IMAGE ]] && ((!force_build)); then
        [[ $APP_IMAGE =~ ^[a-z0-9._/:-]+$ ]] || die "APP_IMAGE must be a lowercase image name (got: $APP_IMAGE)"
        APP_TAG=${APP_TAG:-$(git rev-parse HEAD 2>/dev/null)} || true
        [[ $APP_TAG =~ ^[A-Za-z0-9_.-]{1,128}$ ]] || die 'cannot tell which image to deploy: set APP_TAG or run from the git checkout'
        image_source=registry
        export APP_IMAGE APP_TAG
    else
        # Local build: exported so they win over an APP_IMAGE in .env (compose reads both).
        APP_IMAGE=green-veil-cosmetic-shop-app
        APP_TAG=latest
        image_source=build
        export APP_IMAGE APP_TAG
    fi
}

ensure_env() {
    [[ -f .env ]] && return 0
    [[ -f .env.docker.example ]] || die '.env.docker.example is missing from the deployed tree'
    info 'Creating .env from .env.docker.example with a fresh APP_KEY and database passwords'
    cp .env.docker.example .env
    sed -i \
        -e "s|^APP_KEY=\$|APP_KEY=base64:$(openssl rand -base64 32)|" \
        -e "s|^DB_PASSWORD=.*|DB_PASSWORD=$(openssl rand -hex 16)|" \
        -e "s|^DB_ROOT_PASSWORD=.*|DB_ROOT_PASSWORD=$(openssl rand -hex 16)|" \
        -e "s|^REDIS_PASSWORD=.*|REDIS_PASSWORD=$(openssl rand -hex 24)|" \
        .env
    if [[ -n $app_url ]]; then
        sed -i "s|^APP_URL=.*|APP_URL=${app_url}|" .env
        local domain=${app_url#*://}
        domain=${domain%%[:/]*}
        sed -i "s|^APP_DOMAIN=.*|APP_DOMAIN=${domain}|" .env
    else
        info 'Warning: no DEPLOY_APP_URL given, APP_URL stays at its localhost default'
    fi
    chmod 600 .env
}

# An existing .env is never rewritten (it holds the APP_KEY). The one exception:
# an explicitly requested public port is enforced on every deploy.
apply_public_port() {
    [[ -n $public_port ]] || return 0
    if grep -q '^PUBLIC_PORT=' .env; then
        sed -i "s|^PUBLIC_PORT=.*|PUBLIC_PORT=${public_port}|" .env
    else
        printf 'PUBLIC_PORT=%s\n' "$public_port" >>.env
    fi
    info "Proxy will listen on port $public_port"
}

# Redis now runs with requirepass. A .env from before that has REDIS_PASSWORD empty or
# "null" (Laravel reads "null" as no password): give it a generated one, once. Safe on a
# running server: Redis and the app only pick it up together, when the stack restarts.
ensure_redis_password() {
    local current
    current=$(env_value REDIS_PASSWORD)
    [[ -z $current || $current == null ]] || return 0
    info 'Generating REDIS_PASSWORD in .env (Redis now requires a password)'
    if grep -q '^REDIS_PASSWORD=' .env; then
        sed -i "s|^REDIS_PASSWORD=.*|REDIS_PASSWORD=$(openssl rand -hex 24)|" .env
    else
        printf 'REDIS_PASSWORD=%s\n' "$(openssl rand -hex 24)" >>.env
    fi
}

require_certs() {
    [[ -r certs/origin.pem && -r certs/origin.key ]] \
        || die 'certs/origin.pem and certs/origin.key are missing. Upload the Cloudflare Origin Certificate once with: ./deploy.sh cert <origin.pem> <origin.key>'
}

app_running() {
    [[ -n $("${COMPOSE[@]}" ps --status running -q app 2>/dev/null) ]]
}

rotate() {
    local pattern=$1
    # shellcheck disable=SC2012,SC2086
    ls -1t $pattern 2>/dev/null | tail -n +"$((KEEP + 1))" | xargs -r rm --
}

# Consistent while the shop is running (--single-transaction snapshot, no table locks).
backup() {
    local label=${1:-manual} stamp db files errors tables
    app_running || die 'the app container is not running, nothing to back up (start the stack first)'
    mkdir -p backups
    stamp=$(date +%Y%m%d-%H%M%S)
    db="backups/db-$stamp-$label.sql.gz"
    files="backups/files-$stamp-$label.tar.gz"

    # Errors from both mysqldump and gzip (a full disk, say) are kept and shown on failure.
    if ! errors=$({
        "${COMPOSE[@]}" exec -T mysql sh -c \
            'exec mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --routines --triggers --no-tablespaces "$MYSQL_DATABASE"' \
            | gzip >"$db"
    } 2>&1); then
        rm -f "$db"
        grep -vF 'Using a password on the command line' <<<"$errors" >&2 || true
        die 'database backup failed (see the error above)'
    fi
    gzip -t "$db"
    # A dump without any table means an empty or wrong database: keep it, but say so.
    # Counted, not `grep -q`: that stops at the first match, gunzip then dies of SIGPIPE,
    # and pipefail would report a good dump as an empty one.
    tables=$(gunzip -c "$db" | grep -c '^CREATE TABLE') || true
    if ((tables == 0)); then
        info "Warning: $db contains no tables (empty database?)"
    fi
    info "Database backup: $db"

    if "${COMPOSE[@]}" exec -T app sh -c 'cd /var/www/html/storage/app && [ -d public ] && tar -czf - public' >"$files" 2>/dev/null \
        && gzip -t "$files" && [[ -s $files ]]; then
        info "Uploaded images backup: $files"
    else
        rm -f "$files"
        info 'No uploaded images to back up'
    fi

    rotate 'backups/db-*.sql.gz'
    rotate 'backups/files-*.tar.gz'
}

restore() {
    local file=$restore_file ok=1
    [[ $file =~ ^backups/[A-Za-z0-9._-]+\.(sql\.gz|tar\.gz)$ ]] || die "not a backup file: $file"
    [[ -r $file ]] || die "no such file: $file"
    gzip -t "$file" || die "$file is corrupt"

    info 'Taking a safety backup of the current data first'
    if app_running; then
        backup pre-restore
    fi

    info 'Stopping the shop (proxy, app, worker, scheduler)'
    "${COMPOSE[@]}" stop proxy scheduler worker app

    if [[ $file == *.sql.gz ]]; then
        info "Restoring the database from $file"
        "${COMPOSE[@]}" up -d --wait mysql
        # mysqldump output starts with the table drops/creates, so it replaces the current tables.
        gunzip -c "$file" | "${COMPOSE[@]}" exec -T mysql sh -c \
            'exec mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' || ok=0
    else
        info "Restoring the uploaded images from $file"
        "${COMPOSE[@]}" run --rm -T --no-deps --entrypoint sh app -c '
            set -e
            mkdir -p /var/www/html/storage/app
            tar -xzf - -C /var/www/html/storage/app
        ' <"$file" || ok=0
    fi

    if ((!ok)); then
        "${COMPOSE[@]}" up -d --wait || true
        die 'restore failed, the stack was started again (the safety backup taken above is in backups/)'
    fi

    info 'Starting the stack'
    "${COMPOSE[@]}" up -d --wait
    info 'Restored'
}

dump_diagnostics() {
    "${COMPOSE[@]}" ps || true
    "${COMPOSE[@]}" logs --tail=100 || true
}

# Gets the app image ready: pulled from the registry, or built here as the fallback.
prepare_image() {
    if [[ $image_source == registry ]]; then
        info "Pulling $APP_IMAGE:$APP_TAG"
        docker pull --quiet "$APP_IMAGE:$APP_TAG" >/dev/null \
            || die "cannot pull $APP_IMAGE:$APP_TAG. Has CI pushed it yet (it only builds master)? Is the package public, or did you run 'docker login ghcr.io'? To build on the server instead: remote-deploy.sh deploy --build"
    else
        info 'Building the image on the server (APP_IMAGE is not set, or --build was given)'
        "${COMPOSE[@]}" build --pull app
    fi
}

# Dangling layers always go. For registry images, the current tag and the two before it
# stay for a quick rollback (APP_TAG=<sha> remote-deploy.sh deploy); older ones are removed.
prune_images() {
    docker image prune -f >/dev/null
    [[ $image_source == registry ]] || return 0
    docker image ls "$APP_IMAGE" --format '{{.Tag}}' \
        | grep -vxF -e "$APP_TAG" -e '<none>' \
        | tail -n +3 \
        | xargs -r -I{} docker image rm "$APP_IMAGE:{}" >/dev/null 2>&1 || true
}

# The real proof that the public path works: TLS on the proxy answering /up.
smoke_test() {
    local port
    port=$(grep -E '^PUBLIC_PORT=' .env | tail -1 | cut -d= -f2 || true)
    port=${port:-8443}
    if ! command -v curl >/dev/null 2>&1; then
        info 'curl is not installed, skipping the final HTTPS check'
        return 0
    fi
    local code
    code=$(curl -ksS -o /dev/null -w '%{http_code}' --max-time 15 "https://127.0.0.1:${port}/up" || true)
    [[ $code == 200 ]] || die "the proxy did not answer /up with 200 on port ${port} (got: ${code:-no response})"
    info "HTTPS check passed on port ${port}"
}

deploy() {
    require_docker
    take_lock
    require_certs
    ensure_env
    apply_public_port
    ensure_redis_password
    resolve_image

    if app_running; then
        info 'Backing up the data before touching anything'
        backup pre-deploy
    else
        info 'No running stack yet, skipping the pre-deploy backup'
    fi

    prepare_image

    # Migrations and storage:link run in the app container's entrypoint, so --wait
    # only returns once they have finished. The worker and scheduler start after it.
    # --no-build: the image is ready by now, compose must never build it implicitly.
    info 'Starting the stack'
    if ! "${COMPOSE[@]}" up -d --wait --remove-orphans --no-build; then
        dump_diagnostics
        die 'the stack did not become healthy (see above). Data is untouched; the last backup is in backups/ (restore with ./deploy.sh restore backups/FILE)'
    fi

    "${COMPOSE[@]}" ps
    smoke_test
    prune_images
    info 'Done'
}

case $mode in
    deploy) deploy ;;
    backup)
        require_docker
        take_lock
        backup manual
        ;;
    restore)
        require_docker
        take_lock
        resolve_image
        restore
        ;;
    status)
        require_docker
        "${COMPOSE[@]}" ps
        ;;
    logs)
        require_docker
        "${COMPOSE[@]}" logs -f --tail=100
        ;;
    *) die "unknown mode: $mode" ;;
esac
