<script setup lang="ts">
import { computed } from 'vue';
import { SelectField, TextField } from '@/components/form';
import type { SelectOption } from '@/components/form';

type AddressData = {
    line1: string;
    line2?: string;
    city: string;
    postal_code: string;
    country: string;
};

const props = withDefaults(
    defineProps<{
        idPrefix: string;
        errorPrefix: string;
        countryOptions: SelectOption[];
        errors: Record<string, string | undefined>;
    }>(),
    {
        idPrefix: 'address',
        errorPrefix: 'address',
    },
);

const model = defineModel<AddressData>({ required: true });

/** Checkout holds two address forms, so browsers need to know which one autofill belongs to. */
const autofillSection = computed(() =>
    ['shipping', 'billing'].includes(props.idPrefix)
        ? `${props.idPrefix} `
        : '',
);

const groupLabel = computed(() =>
    props.idPrefix === 'address'
        ? 'Address details'
        : `${props.idPrefix.replace(/_/g, ' ')} address`,
);

/** Errors are keyed `prefix.field` in nested forms and plain `field` when the prefix is empty. */
function errorFor(field: keyof AddressData): string | undefined {
    return props.errors[
        props.errorPrefix ? `${props.errorPrefix}.${field}` : field
    ];
}
</script>

<template>
    <div class="space-y-4" role="group" :aria-label="groupLabel">
        <TextField
            :id="`${idPrefix}_line1`"
            v-model="model.line1"
            label="Address Line 1"
            required
            :autocomplete="`${autofillSection}address-line1`"
            placeholder="42 Willowbrook Lane"
            :error="errorFor('line1')"
        />

        <TextField
            :id="`${idPrefix}_line2`"
            v-model="model.line2"
            label="Apartment, suite, unit"
            subtext="(optional)"
            :autocomplete="`${autofillSection}address-line2`"
            placeholder="Apt 3B"
            :error="errorFor('line2')"
        />

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-[1fr_1.4fr_1fr]">
            <TextField
                :id="`${idPrefix}_city`"
                v-model="model.city"
                label="City"
                required
                :autocomplete="`${autofillSection}address-level2`"
                placeholder="Dublin"
                :error="errorFor('city')"
            />

            <TextField
                :id="`${idPrefix}_postal_code`"
                v-model="model.postal_code"
                label="Postal Code / Eircode"
                required
                :autocomplete="`${autofillSection}postal-code`"
                placeholder="D02 X285"
                :error="errorFor('postal_code')"
            />

            <SelectField
                :id="`${idPrefix}_country`"
                v-model="model.country"
                label="Country"
                required
                :autocomplete="`${autofillSection}country`"
                :options="countryOptions"
                :error="errorFor('country')"
            />
        </div>
    </div>
</template>
