<script setup lang="ts">
import SeoHead from '@/components/storefront/SeoHead';
import { useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import { TextField } from '@/components/form';
import Button from '@/components/ui/Button.vue';
import PageHeader from '@/components/ui/PageHeader.vue';
import { formatMonthYear } from '@/lib/utils';
import {
    updateProfile as updateProfileRoute,
    updatePassword as updatePasswordRoute,
} from '@/actions/App/Http/Controllers/AccountController';

interface ProfileProps {
    profile: {
        name: string;
        email: string;
        /** ISO timestamp the account was created. */
        created_at: string | null;
    };
}

const props = defineProps<ProfileProps>();

const profileForm = useForm({
    name: props.profile.name,
    email: props.profile.email,
    current_password: '',
});

const isChangingEmail = computed(
    () =>
        profileForm.email.trim().toLowerCase() !==
        props.profile.email.toLowerCase(),
);

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updateProfile = () => {
    profileForm.patch(updateProfileRoute.url(), {
        preserveScroll: true,
        onSuccess: () => {
            profileForm.reset('current_password');
            profileForm.defaults();
        },
    });
};

const updatePassword = () => {
    passwordForm.put(updatePasswordRoute.url(), {
        preserveScroll: true,
        onSuccess: () => {
            passwordForm.reset();
        },
    });
};
</script>

<template>
    <SeoHead title="Account Profile & Security" noindex />

    <div class="flex flex-col gap-6">
        <PageHeader title="Profile" />

        <!-- Personal Details Section -->
        <section
            class="rounded-2xl border border-border bg-surface-raised p-6 shadow-satin sm:p-8"
            aria-labelledby="profile-personal-heading"
        >
            <div class="mb-6 flex flex-col gap-1 border-b border-border pb-4">
                <h2
                    id="profile-personal-heading"
                    class="font-serif text-2xl tracking-tight text-ink"
                >
                    Personal Information
                </h2>
                <p class="text-sm text-ink-muted">
                    Update your name and email address.
                    <template v-if="profile.created_at">
                        Member since
                        {{ formatMonthYear(profile.created_at) }}.
                    </template>
                </p>
            </div>

            <form
                @submit.prevent="updateProfile"
                class="flex max-w-xl flex-col gap-4"
                aria-labelledby="profile-personal-heading"
            >
                <!-- Name Field -->
                <TextField
                    id="name"
                    v-model="profileForm.name"
                    type="text"
                    label="Full Name"
                    autocomplete="name"
                    required
                    :error="profileForm.errors.name"
                />

                <!-- Email Field -->
                <TextField
                    id="email"
                    v-model="profileForm.email"
                    type="email"
                    label="Email Address"
                    autocomplete="email"
                    required
                    :error="profileForm.errors.email"
                />

                <TextField
                    v-if="isChangingEmail"
                    id="profile_current_password"
                    v-model="profileForm.current_password"
                    type="password"
                    label="Password to confirm email change"
                    autocomplete="current-password"
                    hint="Required to change the email you sign in with."
                    required
                    :error="profileForm.errors.current_password"
                />

                <div class="flex items-center gap-4 pt-2">
                    <Button
                        type="submit"
                        :disabled="!profileForm.isDirty"
                        :loading="profileForm.processing"
                        size="md"
                    >
                        {{
                            profileForm.processing
                                ? 'Saving...'
                                : 'Save Profile'
                        }}
                    </Button>

                    <span
                        v-if="profileForm.recentlySuccessful"
                        class="animate-fade-in text-sm font-medium text-sage"
                        role="status"
                    >
                        Saved successfully!
                    </span>
                </div>
            </form>
        </section>

        <!-- Password & Security Section -->
        <section
            class="rounded-2xl border border-border bg-surface-raised p-6 shadow-satin sm:p-8"
            aria-labelledby="profile-password-heading"
        >
            <div class="mb-6 flex flex-col gap-1 border-b border-border pb-4">
                <h2
                    id="profile-password-heading"
                    class="font-serif text-2xl tracking-tight text-ink"
                >
                    Security & Password
                </h2>
                <p class="text-sm text-ink-muted">
                    Use a long password that you use nowhere else.
                </p>
            </div>

            <form
                @submit.prevent="updatePassword"
                class="flex max-w-xl flex-col gap-4"
                aria-labelledby="profile-password-heading"
            >
                <!-- Current Password -->
                <TextField
                    id="current_password"
                    v-model="passwordForm.current_password"
                    type="password"
                    label="Current Password"
                    autocomplete="current-password"
                    required
                    placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;"
                    :error="passwordForm.errors.current_password"
                />

                <!-- New Password -->
                <TextField
                    id="password"
                    v-model="passwordForm.password"
                    type="password"
                    label="New Password"
                    autocomplete="new-password"
                    required
                    hint="At least 8 characters"
                    :error="passwordForm.errors.password"
                />

                <!-- Confirm Password -->
                <TextField
                    id="password_confirmation"
                    v-model="passwordForm.password_confirmation"
                    type="password"
                    label="Confirm New Password"
                    autocomplete="new-password"
                    required
                    placeholder="Repeat new password"
                    :error="passwordForm.errors.password_confirmation"
                />

                <div class="flex items-center gap-4 pt-2">
                    <Button
                        type="submit"
                        variant="outline"
                        :loading="passwordForm.processing"
                        size="md"
                    >
                        {{
                            passwordForm.processing
                                ? 'Updating...'
                                : 'Update Password'
                        }}
                    </Button>

                    <span
                        v-if="passwordForm.recentlySuccessful"
                        class="animate-fade-in text-sm font-medium text-sage"
                        role="status"
                    >
                        Password updated!
                    </span>
                </div>
            </form>
        </section>
    </div>
</template>
