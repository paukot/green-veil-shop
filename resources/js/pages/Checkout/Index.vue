<script setup lang="ts">
import SeoHead from '@/components/storefront/SeoHead';
import { computed, onMounted, onUnmounted, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import {
    CheckboxField,
    FormErrorSummary,
    provideErrorSummary,
    TextField,
} from '@/components/form';
import type { SelectOption } from '@/components/form';
import Breadcrumbs from '@/components/storefront/Breadcrumbs.vue';
import AddressFormFields from '@/components/storefront/checkout/AddressFormFields.vue';
import CheckoutMobileSummary from '@/components/storefront/checkout/CheckoutMobileSummary.vue';
import CheckoutOrderSummary from '@/components/storefront/checkout/CheckoutOrderSummary.vue';
import DeliveryMethodSection from '@/components/storefront/checkout/DeliveryMethodSection.vue';
import PaymentMethodSection from '@/components/storefront/checkout/PaymentMethodSection.vue';
import SavedAddressPicker from '@/components/storefront/checkout/SavedAddressPicker.vue';
import { includedTaxCents, money } from '@/lib/money';
import type {
    CheckoutPageProps,
    SavedAddressItem,
    Money,
} from '@/types/storefront';
import { store as checkoutStore } from '@/actions/App/Http/Controllers/CheckoutController';
import { index as cartIndex } from '@/routes/cart';
import { login } from '@/routes';
import { useCart } from '@/composables/useCart';
import { usePromotionCode } from '@/composables/usePromotionCode';
import Button from '@/components/ui/Button.vue';
import Card from '@/components/ui/Card.vue';
import Container from '@/components/ui/Container.vue';
import PageHeader from '@/components/ui/PageHeader.vue';
import { FormSection } from '@/components/form';

const props = defineProps<CheckoutPageProps>();

const countryOptions = computed<SelectOption[]>(() => {
    if (props.countries && props.countries.length > 0) {
        return props.countries;
    }
    return [{ value: 'IE', label: 'Ireland' }];
});

const defaultDelivery =
    props.deliveryOptions.find((d) => d.is_free) ?? props.deliveryOptions[0];
const defaultPayment = props.paymentOptions[0];
const defaultCountry = props.countries?.[0]?.value ?? 'IE';

const defaultSavedAddress = computed<SavedAddressItem | null>(() => {
    if (!props.savedAddresses || props.savedAddresses.length === 0) {
        return null;
    }
    return (
        props.savedAddresses.find((a) => a.is_default) ??
        props.savedAddresses[0] ??
        null
    );
});

const form = useForm({
    customer_name:
        defaultSavedAddress.value?.recipient_name ?? props.customer?.name ?? '',
    customer_email: props.customer?.email ?? '',
    customer_phone: defaultSavedAddress.value?.phone ?? '',
    delivery_option_id: defaultDelivery ? defaultDelivery.id : 0,
    payment_option_id: defaultPayment ? defaultPayment.id : 0,
    shipping_address: {
        line1: defaultSavedAddress.value?.line1 ?? '',
        line2: defaultSavedAddress.value?.line2 ?? '',
        city: defaultSavedAddress.value?.city ?? '',
        postal_code: defaultSavedAddress.value?.postal_code ?? '',
        country: defaultSavedAddress.value?.country ?? defaultCountry,
    },
    billing_same_as_shipping: true,
    billing_address: {
        line1: defaultSavedAddress.value?.line1 ?? '',
        line2: defaultSavedAddress.value?.line2 ?? '',
        city: defaultSavedAddress.value?.city ?? '',
        postal_code: defaultSavedAddress.value?.postal_code ?? '',
        country: defaultSavedAddress.value?.country ?? defaultCountry,
    },
    notes: '',
    selected_address_id: defaultSavedAddress.value?.id ?? null,
    save_address_to_profile: false,
    address_label: '',
});

function selectSavedAddress(address: SavedAddressItem) {
    form.selected_address_id = address.id;
    form.customer_name = address.recipient_name;
    if (address.phone) {
        form.customer_phone = address.phone;
    }
    form.shipping_address = {
        line1: address.line1,
        line2: address.line2 ?? '',
        city: address.city,
        postal_code: address.postal_code,
        country: address.country,
    };
    if (form.billing_same_as_shipping) {
        form.billing_address = { ...form.shipping_address };
    }
    form.save_address_to_profile = false;
    form.address_label = '';
}

function selectNewAddress() {
    form.selected_address_id = null;
    form.shipping_address = {
        line1: '',
        line2: '',
        city: '',
        postal_code: '',
        country: defaultCountry,
    };
    if (form.billing_same_as_shipping) {
        form.billing_address = { ...form.shipping_address };
    }
}

const selectedDelivery = computed(() => {
    return (
        props.deliveryOptions.find((d) => d.id === form.delivery_option_id) ??
        null
    );
});

const selectedPayment = computed(() => {
    return (
        props.paymentOptions.find((p) => p.id === form.payment_option_id) ??
        null
    );
});

/** The chosen option's cost for this bag, priced by the server (free above its threshold). */
const deliveryCost = computed<Money | null>(
    () => selectedDelivery.value?.cost ?? null,
);

const cart = useCart();

onMounted(() => {
    cart.initFromServer(
        props.items,
        props.appliedPromotion,
        props.availablePromotions,
    );
});

const {
    appliedPromotion: activePromo,
    availablePromotions,
    isApplying: isApplyingPromo,
    error: promoError,
    success: promoSuccess,
    applyCode,
    applyOffer,
    remove: removePromotion,
} = usePromotionCode({
    applied: () => props.appliedPromotion,
    available: () => props.availablePromotions,
});

const discount = computed<Money>(
    () => activePromo.value?.discount ?? props.summary.discount,
);

/** Subtotal − discount + delivery, in cents, matching how PlaceOrder totals the order. */
const calculatedTotal = computed<Money>(() =>
    money(
        Math.max(
            0,
            props.summary.subtotal.cents -
                discount.value.cents +
                (deliveryCost.value?.cents ?? 0),
        ),
        props.summary.subtotal.currency,
    ),
);

/** The destination's VAT rate; checkout re-prices VAT as soon as the country changes. */
const taxRateBps = computed<number>(
    () => props.vat.rates[form.shipping_address.country] ?? 0,
);

/** VAT in the total: the server-computed share in the goods plus the delivery's share. */
const tax = computed<Money>(() => {
    const goodsTax =
        props.vat.goods_tax[form.shipping_address.country]?.cents ?? 0;
    return money(
        goodsTax +
            includedTaxCents(deliveryCost.value?.cents ?? 0, taxRateBps.value),
        props.summary.subtotal.currency,
    );
});

// A promotion changes the discount each line carries, so fetch the VAT again.
watch(
    () => discount.value.cents,
    () => router.reload({ only: ['vat'] }),
);

const generalErrors = computed(
    () => form.errors as Record<string, string | undefined>,
);

provideErrorSummary();

/** The input behind a validation error, so the error summary can link to it. */
function fieldIdForError(key: string): string | null {
    const [group, field] = key.split('.');

    if (group === 'shipping_address' || group === 'billing_address') {
        return `${group.replace('_address', '')}_${field}`;
    }

    const ids: Record<string, string | null> = {
        notes: 'order_notes',
        delivery_option_id: null,
        payment_option_id: null,
        payment: null,
        cart: null,
        promotion: null,
    };

    return key in ids ? (ids[key] ?? null) : key;
}

/** Everything the order summary shows, shared by its mobile and desktop copies. */
const summaryProps = computed(() => ({
    items: props.items,
    summary: props.summary,
    appliedPromotion: activePromo.value,
    availablePromotions: availablePromotions.value,
    selectedDelivery: selectedDelivery.value,
    selectedPayment: selectedPayment.value,
    deliveryCost: deliveryCost.value,
    discount: discount.value,
    calculatedTotal: calculatedTotal.value,
    tax: tax.value,
    taxRateBps: taxRateBps.value,
    processing: form.processing,
    isApplyingPromo: isApplyingPromo.value,
    promoError: promoError.value,
    promoSuccess: promoSuccess.value,
}));

// A `location` visit after submitting is the hand-off to the payment provider, so the bag
// is emptied locally. A new asset version also arrives as a `location` visit (a full
// reload of this page), and must leave the bag alone.
const removeLocationListener = router.on('location', (event) => {
    if (event.detail.versionChange) {
        return;
    }

    cart.clearCart();
});

onUnmounted(() => {
    removeLocationListener();
});

function submit() {
    form.post(checkoutStore.url(), {
        preserveScroll: true,
        onSuccess: () => {
            cart.clearCart();
        },
    });
}
</script>

<template>
    <SeoHead title="Secure Checkout" noindex />

    <Container class="flex flex-col gap-8 py-8 lg:gap-12 lg:py-12">
        <div class="flex flex-col gap-4">
            <Breadcrumbs
                inline
                :items="[
                    { name: 'Bag', url: cartIndex.url() },
                    { name: 'Checkout', url: '' },
                ]"
            />
            <PageHeader title="Checkout">
                <template v-if="!customer" #actions>
                    <p class="text-sm text-ink-muted">
                        Have an account?
                        <Link
                            :href="login.url()"
                            class="font-medium text-rose-800 underline underline-offset-4"
                        >
                            Sign in
                        </Link>
                    </p>
                </template>
            </PageHeader>
        </div>

        <!--
            The order summaries sit outside the checkout <form>: each holds its own promo-code
            form, and HTML does not allow nested forms (a browser parsing the server-rendered
            page drops the inner one). The desktop summary's button submits by form id.
        -->
        <div
            class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12 lg:gap-12"
        >
            <div class="flex min-w-0 flex-col gap-8 lg:col-span-7">
                <CheckoutMobileSummary :total="calculatedTotal">
                    <CheckoutOrderSummary
                        id-prefix="mobile"
                        test-id-suffix="-mobile"
                        bare
                        :show-submit="false"
                        v-bind="summaryProps"
                        @apply-promo="applyCode"
                        @apply-offer="applyOffer"
                        @remove-promo="removePromotion"
                    />
                </CheckoutMobileSummary>

                <form
                    id="checkout-form"
                    class="flex flex-col gap-8"
                    aria-label="Checkout"
                    @submit.prevent="submit"
                >
                    <FormErrorSummary
                        :errors="generalErrors"
                        :field-id="fieldIdForError"
                    />

                    <Card padding="lg">
                        <FormSection :step="1" title="Contact">
                            <TextField
                                id="customer_name"
                                v-model="form.customer_name"
                                label="Full name"
                                required
                                placeholder="Lady Catherine"
                                :error="form.errors.customer_name"
                            />
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <TextField
                                    id="customer_email"
                                    v-model="form.customer_email"
                                    type="email"
                                    label="Email"
                                    required
                                    placeholder="catherine@example.com"
                                    :error="form.errors.customer_email"
                                />
                                <TextField
                                    id="customer_phone"
                                    v-model="form.customer_phone"
                                    type="tel"
                                    label="Phone"
                                    subtext="for delivery updates"
                                    placeholder="+353 87 123 4567"
                                    :error="form.errors.customer_phone"
                                />
                            </div>
                        </FormSection>
                    </Card>

                    <Card padding="lg">
                        <FormSection :step="2" title="Shipping address">
                            <SavedAddressPicker
                                v-if="
                                    savedAddresses && savedAddresses.length > 0
                                "
                                :addresses="savedAddresses"
                                :selected-id="form.selected_address_id"
                                @select="selectSavedAddress"
                                @new="selectNewAddress"
                            />

                            <div
                                v-if="form.selected_address_id !== null"
                                class="flex flex-col gap-4 rounded-lg bg-surface-sunken p-4 sm:flex-row sm:items-start sm:justify-between"
                            >
                                <div class="flex flex-col gap-1 text-sm">
                                    <p class="font-medium text-ink">
                                        {{ form.customer_name }}
                                    </p>
                                    <p class="text-ink-muted">
                                        {{ form.shipping_address.line1
                                        }}<template
                                            v-if="form.shipping_address.line2"
                                            >,
                                            {{
                                                form.shipping_address.line2
                                            }}</template
                                        >, {{ form.shipping_address.city }},
                                        {{ form.shipping_address.postal_code }}
                                        ({{ form.shipping_address.country }})
                                    </p>
                                    <p
                                        v-if="form.customer_phone"
                                        class="text-xs text-ink-subtle"
                                    >
                                        Delivery updates to
                                        {{ form.customer_phone }}
                                    </p>
                                </div>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    @click="selectNewAddress"
                                >
                                    Use a different address
                                </Button>
                            </div>

                            <div v-else class="flex flex-col gap-4">
                                <AddressFormFields
                                    id-prefix="shipping"
                                    error-prefix="shipping_address"
                                    v-model="form.shipping_address"
                                    :country-options="countryOptions"
                                    :errors="form.errors"
                                />

                                <div
                                    v-if="customer && canSaveAddress"
                                    class="flex flex-col gap-4 rounded-lg bg-surface-sunken p-4"
                                >
                                    <CheckboxField
                                        id="save_address_to_profile"
                                        v-model="form.save_address_to_profile"
                                        label="Save this address to my account"
                                        description="Keep up to 3 addresses for faster checkout."
                                    />
                                    <TextField
                                        v-if="form.save_address_to_profile"
                                        id="address_label"
                                        v-model="form.address_label"
                                        label="Label"
                                        placeholder="Home, Office, Studio"
                                        subtext="optional"
                                        class="max-w-xs"
                                        :error="form.errors.address_label"
                                    />
                                </div>
                            </div>

                            <div
                                class="flex flex-col gap-4 border-t border-border pt-6"
                            >
                                <CheckboxField
                                    id="billing_same_as_shipping"
                                    v-model="form.billing_same_as_shipping"
                                    label="Billing address is the same as shipping"
                                />
                                <div
                                    v-if="!form.billing_same_as_shipping"
                                    class="flex flex-col gap-4"
                                >
                                    <h3 class="text-sm font-medium text-ink">
                                        Billing address
                                    </h3>
                                    <AddressFormFields
                                        id-prefix="billing"
                                        error-prefix="billing_address"
                                        v-model="form.billing_address"
                                        :country-options="countryOptions"
                                        :errors="form.errors"
                                    />
                                </div>
                            </div>
                        </FormSection>
                    </Card>

                    <Card padding="lg">
                        <FormSection :step="3" title="Delivery">
                            <DeliveryMethodSection
                                v-model="form.delivery_option_id"
                                :options="deliveryOptions"
                                :error="form.errors.delivery_option_id"
                            />
                        </FormSection>
                    </Card>

                    <Card padding="lg">
                        <FormSection :step="4" title="Payment">
                            <PaymentMethodSection
                                v-model="form.payment_option_id"
                                v-model:notes="form.notes"
                                :options="paymentOptions"
                                :errors="form.errors"
                            />
                        </FormSection>
                    </Card>

                    <Button
                        type="submit"
                        size="lg"
                        block
                        class="lg:hidden"
                        :loading="form.processing"
                    >
                        {{
                            selectedPayment?.driver === 'stripe'
                                ? 'Continue to payment'
                                : 'Place order'
                        }}
                        · {{ calculatedTotal.formatted }}
                    </Button>
                </form>
            </div>

            <div class="hidden lg:col-span-5 lg:block">
                <CheckoutOrderSummary
                    id-prefix="desktop"
                    test-id-suffix="-desktop"
                    form-id="checkout-form"
                    v-bind="summaryProps"
                    @apply-promo="applyCode"
                    @apply-offer="applyOffer"
                    @remove-promo="removePromotion"
                />
            </div>
        </div>
    </Container>
</template>
