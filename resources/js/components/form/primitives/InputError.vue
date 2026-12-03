<script setup lang="ts">
import { useErrorsSummarised } from '@/components/form/errorSummary';
import { cn } from '@/lib/utils';

interface Props {
    message?: string | null;
    id?: string;
    class?: string;
}

const props = defineProps<Props>();

// Inside a form with an error summary the summary is the one announcement; the message
// stays linked to its input through aria-describedby.
const isSummarised = useErrorsSummarised();
</script>

<template>
    <p
        v-if="message"
        :id="id"
        :role="isSummarised ? undefined : 'alert'"
        :class="cn('mt-2 text-xs text-danger-600', props.class)"
    >
        {{ message }}
    </p>
</template>
