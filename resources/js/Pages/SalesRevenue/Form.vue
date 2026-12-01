<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ArrowLeft, DollarSign, Save, UserPlus } from 'lucide-vue-next';
import AddCustomerModal from '@/Components/AddCustomerModal.vue';
import Badge from '@/Components/Badge.vue';
import Breadcrumbs from '@/Components/Breadcrumbs.vue';
import FormField from '@/Components/FormField.vue';
import LinkButton from '@/Components/LinkButton.vue';
import PageCard from '@/Components/PageCard.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextInput from '@/Components/TextInput.vue';
import { validationErrors } from '@/lib/alert';
import { branchTrail } from '@/lib/breadcrumbs';
import { calculate, displayCents, toCents } from '@/lib/vat';

/*
 * ONE form for Add and Edit.
 * The field names are stable. Phase 3 (AI scan) fills the same names:
 * customer_id, entry_date, order_status, payment_method, description,
 * invoice_no, gross_amount, discount, vat_rate.
 */
const props = defineProps({
    branch: { type: Object, required: true },
    customers: { type: Array, required: true },
    options: { type: Object, required: true },
    record: { type: Object, default: null },
    defaults: { type: Object, required: true },
});

const isEdit = computed(() => props.record !== null);
const title = computed(() => (isEdit.value ? 'Edit Sales Revenue' : 'Add Sales Revenue'));
const listUrl = computed(() => route('branches.sales-revenue.index', props.branch.id));

const form = useForm({
    customer_id: props.defaults.customer_id,
    entry_date: props.defaults.entry_date,
    order_status: props.defaults.order_status,
    payment_method: props.defaults.payment_method,
    description: props.defaults.description,
    invoice_no: props.defaults.invoice_no,
    gross_amount: props.defaults.gross_amount,
    discount: props.defaults.discount,
    vat_rate: props.defaults.vat_rate,
});

// Customers: a local copy, so a customer from the modal can be added.
const customerList = ref([...props.customers]);
const customerOptions = computed(() => customerList.value.map((c) => ({ value: c.id, label: c.name })));
const selectedCustomer = computed(() => customerList.value.find((c) => c.id === form.customer_id) ?? null);

const showCustomerModal = ref(false);

function onCustomerCreated(customer) {
    customerList.value = [...customerList.value, customer].sort((a, b) =>
        a.id === props.defaults.customer_id ? -1 : b.id === props.defaults.customer_id ? 1 : a.name.localeCompare(b.name),
    );
    form.customer_id = customer.id;
    form.clearErrors('customer_id');
    showCustomerModal.value = false;
}

const statusOptions = computed(() => props.options.order_statuses.map((s) => ({ value: s, label: s })));
const paymentOptions = computed(() => props.options.payment_methods.map((s) => ({ value: s, label: s })));
const vatOptions = computed(() => props.options.vat_rates.map((r) => ({ value: r.value, label: r.label })));
const vatType = computed(() => props.options.vat_rates.find((r) => r.value === form.vat_rate)?.type ?? null);

// Live preview with the same formula as the server. The server recalculates on save.
const preview = computed(() => calculate(form.gross_amount, form.discount, form.vat_rate));
const show = (key) => (preview.value.valid ? displayCents(preview.value.cents[key]) : '—');
const discountTooBig = computed(() => preview.value.error === 'discount_more_than_gross');

/** On blur: show the amount with 2 decimals and a thousands separator. */
function tidyMoney(field) {
    const cents = toCents(form[field]);

    if (cents !== null) {
        form[field] = displayCents(cents);
    }
}

function submit() {
    const options = {
        preserveScroll: true,
        onError: (errors) => validationErrors(errors),
    };

    if (isEdit.value) {
        form.put(route('branches.sales-revenue.update', [props.branch.id, props.record.id]), options);
    } else {
        form.post(route('branches.sales-revenue.store', props.branch.id), options);
    }
}
</script>

<template>
    <Head :title="title" />

    <Breadcrumbs :items="branchTrail(branch, [{ label: title }])" />

    <div class="max-w-3xl">
        <PageCard :title="title" :icon="DollarSign">
            <template #actions>
                <LinkButton :href="listUrl" size="sm">
                    <ArrowLeft class="size-4" aria-hidden="true" />
                    Back
                </LinkButton>
            </template>

            <form class="space-y-5" novalidate @submit.prevent="submit">
                <FormField label="Client Name" for="client_name">
                    <TextInput id="client_name" :model-value="branch.business_account.client_name" readonly tabindex="-1" />
                </FormField>

                <FormField label="Business Name" for="business_name">
                    <TextInput id="business_name" :model-value="branch.business_account.business_name" readonly tabindex="-1" />
                </FormField>

                <FormField label="Branch Address" for="branch_address">
                    <TextInput id="branch_address" :model-value="branch.address" readonly tabindex="-1" />
                </FormField>

                <FormField label="Customer" for="customer_id" required :error="form.errors.customer_id">
                    <template #badge>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded text-sm font-medium text-link hover:underline"
                            @click="showCustomerModal = true"
                        >
                            <UserPlus class="size-3.5" aria-hidden="true" />
                            Add Customer
                        </button>
                    </template>
                    <SelectInput
                        id="customer_id"
                        v-model="form.customer_id"
                        :options="customerOptions"
                        placeholder="Select a customer"
                        :invalid="!!form.errors.customer_id"
                    />
                </FormField>

                <FormField label="Date" for="entry_date" required :error="form.errors.entry_date">
                    <TextInput id="entry_date" v-model="form.entry_date" type="date" :invalid="!!form.errors.entry_date" />
                </FormField>

                <FormField label="TIN" for="customer_tin">
                    <TextInput id="customer_tin" :model-value="selectedCustomer?.tin ?? ''" readonly tabindex="-1" />
                </FormField>

                <FormField label="Address" for="customer_address">
                    <TextInput id="customer_address" :model-value="selectedCustomer?.address ?? ''" readonly tabindex="-1" />
                </FormField>

                <FormField label="Order Status" for="order_status" required :error="form.errors.order_status">
                    <SelectInput
                        id="order_status"
                        v-model="form.order_status"
                        :options="statusOptions"
                        placeholder="Select an order status"
                        :invalid="!!form.errors.order_status"
                    />
                </FormField>

                <FormField label="Payment Method" for="payment_method" required :error="form.errors.payment_method">
                    <SelectInput
                        id="payment_method"
                        v-model="form.payment_method"
                        :options="paymentOptions"
                        placeholder="Select a payment method"
                        :invalid="!!form.errors.payment_method"
                    />
                </FormField>

                <FormField label="Description" for="description" required :error="form.errors.description">
                    <TextInput
                        id="description"
                        v-model="form.description"
                        maxlength="255"
                        autocomplete="off"
                        :invalid="!!form.errors.description"
                    />
                </FormField>

                <FormField label="Invoice No." for="invoice_no" required :error="form.errors.invoice_no">
                    <TextInput
                        id="invoice_no"
                        v-model="form.invoice_no"
                        maxlength="50"
                        autocomplete="off"
                        :invalid="!!form.errors.invoice_no"
                    />
                </FormField>

                <FormField
                    label="Gross Amount"
                    for="gross_amount"
                    required
                    hint="VAT-inclusive, before discount."
                    :error="form.errors.gross_amount"
                >
                    <TextInput
                        id="gross_amount"
                        v-model="form.gross_amount"
                        inputmode="decimal"
                        autocomplete="off"
                        class="text-right tabular-nums"
                        :invalid="!!form.errors.gross_amount"
                        @blur="tidyMoney('gross_amount')"
                    />
                </FormField>

                <FormField
                    label="Discount"
                    for="discount"
                    hint="A fixed amount off the gross, as shown on the receipt."
                    :error="form.errors.discount || (discountTooBig ? 'The discount cannot be more than the gross amount.' : '')"
                >
                    <TextInput
                        id="discount"
                        v-model="form.discount"
                        inputmode="decimal"
                        autocomplete="off"
                        class="text-right tabular-nums"
                        :invalid="!!form.errors.discount || discountTooBig"
                        @blur="tidyMoney('discount')"
                    />
                </FormField>

                <FormField
                    label="Amount after discount"
                    for="amount_after_discount"
                    hint="What was actually charged. Total Vat and Net of Vat are computed from this."
                >
                    <TextInput
                        id="amount_after_discount"
                        :model-value="show('after')"
                        readonly
                        tabindex="-1"
                        class="text-right font-semibold tabular-nums"
                        aria-live="polite"
                    />
                </FormField>

                <FormField label="Vat %" for="vat_rate" required :error="form.errors.vat_rate">
                    <SelectInput
                        id="vat_rate"
                        v-model="form.vat_rate"
                        :options="vatOptions"
                        placeholder="Select a VAT rate"
                        :invalid="!!form.errors.vat_rate"
                    />
                    <p v-if="vatType" class="flex items-center gap-2 pt-1 text-xs text-slate-500">
                        Will be recorded as:
                        <Badge tone="success">{{ vatType }}</Badge>
                    </p>
                </FormField>

                <div class="grid gap-5 sm:grid-cols-2">
                    <FormField label="Total Vat" for="total_vat">
                        <TextInput
                            id="total_vat"
                            :model-value="show('vat')"
                            readonly
                            tabindex="-1"
                            class="text-right tabular-nums"
                            aria-live="polite"
                        />
                    </FormField>
                    <FormField label="Net Of Vat" for="net_of_vat">
                        <TextInput
                            id="net_of_vat"
                            :model-value="show('net')"
                            readonly
                            tabindex="-1"
                            class="text-right tabular-nums"
                            aria-live="polite"
                        />
                    </FormField>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-card-border pt-5 sm:flex-row sm:justify-end">
                    <LinkButton :href="listUrl" variant="secondary">Cancel</LinkButton>
                    <PrimaryButton :loading="form.processing" :loading-text="isEdit ? 'Updating...' : 'Saving...'">
                        <span class="inline-flex items-center gap-2">
                            <Save class="size-4" aria-hidden="true" />
                            {{ isEdit ? 'Update Data' : 'Insert Data' }}
                        </span>
                    </PrimaryButton>
                </div>
            </form>
        </PageCard>
    </div>

    <AddCustomerModal :show="showCustomerModal" @close="showCustomerModal = false" @created="onCustomerCreated" />
</template>
