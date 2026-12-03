<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { store as storeReview } from '@/actions/App/Http/Controllers/ReviewController';
import { TextareaField, TextField } from '@/components/form';
import StarRatingInput from '@/components/storefront/reviews/StarRatingInput.vue';
import Button from '@/components/ui/Button.vue';

const props = defineProps<{
    productSlug: string;
    productName: string;
}>();

const emit = defineEmits<{
    submitted: [];
    cancel: [];
}>();

const form = useForm({
    rating: null as number | null,
    title: '',
    body: '',
});

function submit() {
    form.post(storeReview.url(props.productSlug), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            emit('submitted');
        },
    });
}
</script>

<template>
    <form
        class="flex flex-col gap-5"
        :aria-label="`Review ${productName}`"
        novalidate
        @submit.prevent="submit"
    >
        <StarRatingInput v-model="form.rating" :error="form.errors.rating" />

        <TextField
            v-model="form.title"
            label="Headline"
            subtext="Optional"
            maxlength="120"
            :placeholder="`Sum up ${productName} in a few words`"
            :error="form.errors.title"
        />

        <TextareaField
            v-model="form.body"
            label="Your review"
            required
            :rows="5"
            maxlength="2000"
            hint="At least 20 characters. How did it feel, and what changed?"
            :error="form.errors.body"
        />

        <p class="text-xs text-ink-subtle">
            Reviews are checked by our team before they appear. We show your
            first name and initial only.
        </p>

        <div class="flex flex-wrap gap-3">
            <Button type="submit" :loading="form.processing">
                {{ form.processing ? 'Sending' : 'Submit review' }}
            </Button>
            <Button type="button" variant="ghost" @click="emit('cancel')">
                Cancel
            </Button>
        </div>
    </form>
</template>
