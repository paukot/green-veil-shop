<script setup lang="ts">
import SeoHead from '@/components/storefront/SeoHead';
import { computed, reactive, ref, toRef } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { CheckboxField, TextField, type SelectOption } from '@/components/form';
import AddressFormFields from '@/components/storefront/checkout/AddressFormFields.vue';
import { MapPinIcon, PhoneIcon, PlusIcon } from '@lucide/vue';
import Badge from '@/components/ui/Badge.vue';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Chip from '@/components/ui/Chip.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Modal from '@/components/ui/Modal.vue';
import type { SavedAddressItem } from '@/types/storefront';
import {
    store as storeAddressRoute,
    update as updateAddressRoute,
    destroy as destroyAddressRoute,
    defaultMethod as setDefaultAddressRoute,
} from '@/routes/account/addresses';

interface AddressesProps {
    addresses: SavedAddressItem[];
    countries: SelectOption[];
    maxAddresses: number;
    canAddAddress: boolean;
}

const props = defineProps<AddressesProps>();

const isFormOpen = ref(false);
const editingAddressId = ref<number | null>(null);
const deletingAddress = ref<SavedAddressItem | null>(null);

const defaultCountry = String(props.countries?.[0]?.value ?? 'IE');

interface AddressFormData {
    label: string;
    recipient_name: string;
    phone: string;
    line1: string;
    line2: string;
    city: string;
    postal_code: string;
    country: string;
    is_default: boolean;
    address_limit?: string;
}

const form = useForm<AddressFormData>({
    label: 'Home',
    recipient_name: '',
    phone: '',
    line1: '',
    line2: '',
    city: '',
    postal_code: '',
    country: defaultCountry,
    is_default: false,
});

/** The postal fields as one object for AddressFormFields, written straight through to the form. */
const addressFields = reactive({
    line1: toRef(form, 'line1'),
    line2: toRef(form, 'line2'),
    city: toRef(form, 'city'),
    postal_code: toRef(form, 'postal_code'),
    country: toRef(form, 'country'),
});

const labelPresets = ['Home', 'Work', 'Studio', 'Other'];

function selectPresetLabel(preset: string) {
    form.label = preset;
}

function openCreateForm() {
    editingAddressId.value = null;
    form.resetAndClearErrors();
    // The first address saved becomes the default.
    form.is_default = props.addresses.length === 0;
    isFormOpen.value = true;
}

function openEditForm(address: SavedAddressItem) {
    editingAddressId.value = address.id;
    form.resetAndClearErrors();
    Object.assign(form, {
        label: address.label,
        recipient_name: address.recipient_name,
        phone: address.phone ?? '',
        line1: address.line1,
        line2: address.line2 ?? '',
        city: address.city,
        postal_code: address.postal_code,
        country: address.country,
        is_default: address.is_default,
    } satisfies AddressFormData);
    isFormOpen.value = true;
}

function closeForm() {
    isFormOpen.value = false;
    editingAddressId.value = null;
    form.resetAndClearErrors();
}

function submitForm() {
    if (editingAddressId.value !== null) {
        form.put(updateAddressRoute.url({ address: editingAddressId.value }), {
            preserveScroll: true,
            onSuccess: () => closeForm(),
        });
    } else {
        form.post(storeAddressRoute.url(), {
            preserveScroll: true,
            onSuccess: () => closeForm(),
        });
    }
}

function confirmDelete(address: SavedAddressItem) {
    deletingAddress.value = address;
}

function cancelDelete() {
    deletingAddress.value = null;
}

function executeDelete() {
    if (!deletingAddress.value) return;

    router.delete(
        destroyAddressRoute.url({ address: deletingAddress.value.id }),
        {
            preserveScroll: true,
            onSuccess: () => {
                deletingAddress.value = null;
            },
        },
    );
}

function setDefaultAddress(address: SavedAddressItem) {
    router.patch(
        setDefaultAddressRoute.url({ address: address.id }),
        {},
        {
            preserveScroll: true,
        },
    );
}

const formTitle = computed(() => {
    return editingAddressId.value
        ? 'Edit Shipping Address'
        : 'Add New Shipping Address';
});
</script>

<template>
    <SeoHead title="Saved Shipping Addresses" noindex />

    <section class="flex flex-col gap-6" aria-labelledby="addresses-heading">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
        >
            <div class="flex flex-col gap-2">
                <h1
                    id="addresses-heading"
                    class="flex items-baseline gap-3 font-serif text-3xl text-ink"
                >
                    Addresses
                    <span class="font-sans text-sm text-ink-subtle">
                        {{ addresses.length }} of {{ maxAddresses }}
                    </span>
                </h1>
                <p class="text-sm text-ink-muted">
                    Save up to {{ maxAddresses }} delivery addresses for faster
                    checkout.
                </p>
            </div>
            <Button :disabled="!canAddAddress" @click="openCreateForm">
                <template #icon>
                    <PlusIcon class="size-4" aria-hidden="true" />
                </template>
                Add address
            </Button>
        </div>

        <p
            v-if="!canAddAddress"
            class="rounded-lg bg-surface-sunken p-4 text-sm text-ink-muted"
            role="status"
        >
            You've saved the maximum of {{ maxAddresses }} addresses. Edit or
            remove one to add another.
        </p>

        <ul
            v-if="addresses.length > 0"
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3"
            aria-label="Saved addresses"
        >
            <Card
                v-for="address in addresses"
                :key="address.id"
                as="li"
                :aria-labelledby="`address-${address.id}-name`"
                :data-address-id="address.id"
                :class="
                    address.is_default
                        ? 'flex flex-col gap-4 border-rose-300 ring-1 ring-rose-300'
                        : 'flex flex-col gap-4'
                "
            >
                <div class="flex flex-wrap items-center gap-2">
                    <Badge>{{ address.label }}</Badge>
                    <Badge v-if="address.is_default" tone="brand"
                        >Default</Badge
                    >
                </div>
                <address
                    class="flex flex-col gap-1 text-sm text-ink-muted not-italic"
                >
                    <span
                        :id="`address-${address.id}-name`"
                        class="font-serif text-lg text-ink"
                        >{{ address.recipient_name }}</span
                    >
                    <span>
                        {{ address.line1
                        }}<template v-if="address.line2"
                            >, {{ address.line2 }}</template
                        >
                    </span>
                    <span>{{ address.city }}, {{ address.postal_code }}</span>
                    <span>{{ address.country_name || address.country }}</span>
                    <span
                        v-if="address.phone"
                        class="flex items-center gap-2 pt-1"
                    >
                        <PhoneIcon class="size-3" aria-hidden="true" />
                        {{ address.phone }}
                    </span>
                </address>
                <div
                    class="mt-auto flex flex-wrap items-center gap-2 border-t border-border pt-4"
                >
                    <Button
                        size="sm"
                        variant="outline"
                        @click="openEditForm(address)"
                    >
                        Edit<span class="sr-only">
                            {{ address.label }} address,
                            {{ address.recipient_name }}</span
                        >
                    </Button>
                    <Button
                        v-if="!address.is_default"
                        size="sm"
                        variant="ghost"
                        @click="setDefaultAddress(address)"
                    >
                        Make default<span class="sr-only">
                            {{ address.label }} address,
                            {{ address.recipient_name }}</span
                        >
                    </Button>
                    <Button
                        size="sm"
                        variant="ghost"
                        class="ml-auto text-danger-600 hover:bg-danger-50"
                        @click="confirmDelete(address)"
                    >
                        Remove<span class="sr-only">
                            {{ address.label }} address,
                            {{ address.recipient_name }}</span
                        >
                    </Button>
                </div>
            </Card>
        </ul>

        <EmptyState
            v-else
            title="No saved addresses"
            description="Save where you usually receive deliveries for one-click checkout."
        >
            <template #icon>
                <MapPinIcon aria-hidden="true" />
            </template>
            <template #actions>
                <Button @click="openCreateForm">
                    Add your first address
                </Button>
            </template>
        </EmptyState>
    </section>

    <Modal :open="isFormOpen" :title="formTitle" size="lg" @close="closeForm">
        <form
            id="address-form"
            :aria-label="editingAddressId ? 'Edit address' : 'Add address'"
            class="flex flex-col gap-4"
            @submit.prevent="submitForm"
        >
            <div class="flex flex-col gap-3">
                <p
                    id="address-label-presets-heading"
                    class="text-sm font-medium text-ink"
                >
                    Label
                </p>
                <div
                    class="flex flex-wrap gap-2"
                    role="group"
                    aria-labelledby="address-label-presets-heading"
                >
                    <Chip
                        v-for="preset in labelPresets"
                        :key="preset"
                        :selected="form.label === preset"
                        @click="selectPresetLabel(preset)"
                    >
                        {{ preset }}
                    </Chip>
                </div>
                <TextField
                    id="label"
                    v-model="form.label"
                    placeholder="Or type your own, e.g. Parents"
                    aria-label="Address label"
                    :error="form.errors.label"
                />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <TextField
                    id="recipient_name"
                    v-model="form.recipient_name"
                    label="Recipient"
                    required
                    autocomplete="name"
                    placeholder="Jane Doe"
                    :error="form.errors.recipient_name"
                />
                <TextField
                    id="phone"
                    v-model="form.phone"
                    type="tel"
                    label="Phone"
                    autocomplete="tel"
                    subtext="for delivery updates"
                    placeholder="+353 87 123 4567"
                    :error="form.errors.phone"
                />
            </div>
            <AddressFormFields
                v-model="addressFields"
                id-prefix="address"
                error-prefix=""
                :country-options="countries"
                :errors="form.errors"
            />
            <CheckboxField
                id="is_default"
                v-model="form.is_default"
                label="Use as my default address"
            />
            <p
                v-if="form.errors.address_limit"
                class="text-sm text-danger-600"
                role="alert"
            >
                {{ form.errors.address_limit }}
            </p>
        </form>

        <template #footer>
            <Button variant="ghost" @click="closeForm">Cancel</Button>
            <Button
                type="submit"
                form="address-form"
                :loading="form.processing"
            >
                Save address
            </Button>
        </template>
    </Modal>

    <Modal
        :open="Boolean(deletingAddress)"
        title="Remove this address?"
        :description="
            deletingAddress
                ? `“${deletingAddress.label}” (${deletingAddress.formatted}) will be removed. This can't be undone.`
                : undefined
        "
        size="sm"
        role="alertdialog"
        @close="cancelDelete"
    >
        <template #footer>
            <Button variant="ghost" autofocus @click="cancelDelete">
                Keep it
            </Button>
            <Button variant="danger" @click="executeDelete"
                >Remove address</Button
            >
        </template>
    </Modal>
</template>
