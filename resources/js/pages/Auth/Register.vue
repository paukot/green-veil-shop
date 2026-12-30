<script setup lang="ts">
import SeoHead from '@/components/storefront/SeoHead';
import { Link, useForm } from '@inertiajs/vue3';
import { TextField } from '@/components/form';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import { login, register } from '@/routes';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(register.url(), {
        onFinish: () => {
            form.reset('password', 'password_confirmation');
        },
    });
};
</script>

<template>
    <SeoHead title="Create an Account" noindex />

    <div class="px-5 py-10 sm:px-8 sm:py-16 lg:py-20">
        <Card padding="lg" class="mx-auto flex max-w-110 flex-col gap-8">
            <header class="flex flex-col gap-3 text-center">
                <h1
                    id="register-heading"
                    class="font-serif text-4xl tracking-tight text-balance text-ink"
                >
                    Create your account
                </h1>
                <p class="text-base text-pretty text-ink-muted">
                    Create an account to save your favourites and track orders.
                </p>
            </header>

            <form
                @submit.prevent="submit"
                class="space-y-4"
                aria-labelledby="register-heading"
            >
                <!-- Full Name -->
                <TextField
                    id="name"
                    v-model="form.name"
                    type="text"
                    label="Full Name"
                    autocomplete="name"
                    required
                    placeholder="Emma Evans"
                    :error="form.errors.name"
                />

                <!-- Email Address -->
                <TextField
                    id="email"
                    v-model="form.email"
                    type="email"
                    label="Email Address"
                    autocomplete="email"
                    required
                    placeholder="emma@example.com"
                    :error="form.errors.email"
                />

                <!-- Password -->
                <TextField
                    id="password"
                    v-model="form.password"
                    type="password"
                    label="Password"
                    autocomplete="new-password"
                    required
                    hint="At least 8 characters"
                    :error="form.errors.password"
                />

                <!-- Password Confirmation -->
                <TextField
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    label="Confirm Password"
                    autocomplete="new-password"
                    required
                    placeholder="Repeat password"
                    :error="form.errors.password_confirmation"
                />

                <!-- Terms info -->
                <p class="text-sm text-ink-muted">
                    We use your email to sign you in and to send updates about
                    your orders.
                </p>

                <!-- Submit Button -->
                <Button
                    type="submit"
                    :loading="form.processing"
                    size="md"
                    block
                    class="mt-2"
                >
                    {{
                        form.processing
                            ? 'Creating Account...'
                            : 'Create Account'
                    }}
                </Button>
            </form>

            <p
                class="border-t border-border pt-6 text-center text-sm text-ink-muted"
            >
                Already have an account?
                <Link
                    :href="login.url()"
                    class="font-medium text-accent underline underline-offset-4 hover:text-ink"
                >
                    Sign in
                </Link>
            </p>
        </Card>
    </div>
</template>
