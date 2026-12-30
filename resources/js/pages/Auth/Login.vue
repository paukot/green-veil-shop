<script setup lang="ts">
import SeoHead from '@/components/storefront/SeoHead';
import { Link, useForm } from '@inertiajs/vue3';
import { CheckboxField, TextField } from '@/components/form';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import { login, register } from '@/routes';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(login.url(), {
        onFinish: () => {
            form.reset('password');
        },
    });
};
</script>

<template>
    <SeoHead title="Sign In" noindex />

    <div class="px-5 py-10 sm:px-8 sm:py-16 lg:py-20">
        <Card padding="lg" class="mx-auto flex max-w-110 flex-col gap-8">
            <header class="flex flex-col gap-3 text-center">
                <h1
                    id="login-heading"
                    class="font-serif text-4xl tracking-tight text-balance text-ink"
                >
                    Sign in to your account
                </h1>
                <p class="text-base text-pretty text-ink-muted">
                    Access your saved favourites, bag, and order history.
                </p>
            </header>

            <form
                @submit.prevent="submit"
                class="flex flex-col gap-4"
                aria-labelledby="login-heading"
            >
                <!-- General / throttled error -->
                <div
                    v-if="form.errors.email && !form.email"
                    class="rounded-lg bg-critical-tint p-4 text-sm text-critical"
                    role="alert"
                >
                    {{ form.errors.email }}
                </div>

                <!-- Email Input -->
                <TextField
                    id="email"
                    v-model="form.email"
                    type="email"
                    label="Email Address"
                    autocomplete="email"
                    required
                    placeholder="you@example.com"
                    :error="form.email ? form.errors.email : undefined"
                />

                <!-- Password Input -->
                <TextField
                    id="password"
                    v-model="form.password"
                    type="password"
                    label="Password"
                    autocomplete="current-password"
                    required
                    placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;"
                    :error="form.errors.password"
                />

                <!-- Remember Me Checkbox -->
                <div class="flex items-center justify-between">
                    <CheckboxField
                        id="remember"
                        v-model="form.remember"
                        label="Remember this device"
                    />
                </div>

                <!-- Submit Button -->
                <Button
                    type="submit"
                    :loading="form.processing"
                    size="md"
                    block
                >
                    {{ form.processing ? 'Signing In...' : 'Sign In' }}
                </Button>
            </form>

            <p
                class="border-t border-border pt-6 text-center text-sm text-ink-muted"
            >
                New to Green Veil?
                <Link
                    :href="register.url()"
                    class="font-medium text-accent underline underline-offset-4 hover:text-ink"
                >
                    Create an account
                </Link>
            </p>
        </Card>
    </div>
</template>
