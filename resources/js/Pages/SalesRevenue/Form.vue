<script setup>
import { computed, nextTick, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, DollarSign, Info, Save, ScanLine, UserPlus } from 'lucide-vue-next';
import AddCustomerModal from '@/Components/AddCustomerModal.vue';
import Badge from '@/Components/Badge.vue';
import Breadcrumbs from '@/Components/Breadcrumbs.vue';
import FieldMark from '@/Components/FieldMark.vue';
import FormField from '@/Components/FormField.vue';
import InvoicePhoto from '@/Components/InvoiceScan/InvoicePhoto.vue';
import ScanPanel from '@/Components/InvoiceScan/ScanPanel.vue';
import ScanProgress from '@/Components/InvoiceScan/ScanProgress.vue';
import LinkButton from '@/Components/LinkButton.vue';
import PageCard from '@/Components/PageCard.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextInput from '@/Components/TextInput.vue';
import { sessionExpired, toast, validationErrors } from '@/lib/alert';
import { branchTrail } from '@/lib/breadcrumbs';
import { deleteScan, prepareUpload, sendScan } from '@/lib/invoiceScan';
import { calculate, displayCents, toCents } from '@/lib/vat';

/*
 * ONE form for Add and Edit.
 * The field names are stable. The AI scan fills the same names:
 * customer_id, entry_date, payment_method, description, invoice_no,
 * gross_amount, discount, vat_rate. The AI never saves a record:
 * the user checks the form and presses Insert Data.
 */
const props = defineProps({
    branch: { type: Object, required: true },
    customers: { type: Array, required: true },
    options: { type: Object, required: true },
    record: { type: Object, default: null },
    defaults: { type: Object, required: true },
    scan: { type: Object, default: null }, // saved photo (Edit page)
    scanFeature: { type: Object, default: () => ({ enabled: false, max_upload_mb: 10 }) },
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
    invoice_scan_id: null,
});

// Customers: a local copy, so a customer from the modal can be added.
const customerList = ref([...props.customers]);
const customerOptions = computed(() => customerList.value.map((c) => ({ value: c.id, label: c.name })));
const selectedCustomer = computed(() => customerList.value.find((c) => c.id === form.customer_id) ?? null);

const showCustomerModal = ref(false);
const customerModalInitial = ref(null);

function openCustomerModal(initial = null) {
    customerModalInitial.value = initial;
    showCustomerModal.value = true;
}

function onCustomerCreated(customer) {
    customerList.value = [...customerList.value, customer].sort((a, b) =>
        a.id === props.defaults.customer_id ? -1 : b.id === props.defaults.customer_id ? 1 : a.name.localeCompare(b.name),
    );
    form.customer_id = customer.id;
    form.clearErrors('customer_id');
    showCustomerModal.value = false;
    customerHint.value = null;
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

/* ------------------------------------------------------------------ */
/* AI scan                                                             */
/* ------------------------------------------------------------------ */

const SCAN_FIELDS = ['entry_date', 'invoice_no', 'description', 'payment_method', 'gross_amount', 'discount', 'vat_rate', 'customer_id'];

// stage: 'choose' (scan panel) | 'scanning' | 'form'
const stage = ref(!isEdit.value && props.scanFeature.enabled ? 'choose' : 'form');
const scanError = ref('');
const scanning = reactive({ previewUrl: null, fileName: '' });
const photo = ref(props.scan); // { image_url, mime, original_name }
const scanResult = ref(null); // { scan_id } after a scan on this page
const marks = reactive({}); // field => { status, note }
const customerHint = ref(null);
const retaking = ref(false);
let controller = null;
let applying = false;

const checkCount = computed(() => Object.values(marks).filter((m) => m.status === 'check').length);

// When the user edits a field, its mark goes away.
for (const key of SCAN_FIELDS) {
    watch(
        () => form[key],
        () => {
            if (!applying) {
                delete marks[key];

                if (key === 'customer_id') {
                    customerHint.value = null;
                }
            }
        },
    );
}

function clearPreview() {
    if (scanning.previewUrl) {
        URL.revokeObjectURL(scanning.previewUrl);
    }
    scanning.previewUrl = null;
}

onBeforeUnmount(() => {
    controller?.abort();
    clearPreview();
});

async function startScan(original) {
    scanError.value = '';
    const maxBytes = props.scanFeature.max_upload_mb * 1024 * 1024;

    const file = await prepareUpload(original);

    if (file.size > maxBytes) {
        scanError.value = `The file is too big. The limit is ${props.scanFeature.max_upload_mb} MB.`;
        toast('error', scanError.value);
        return;
    }

    clearPreview();
    scanning.previewUrl = file.type.startsWith('image/') && file.type !== 'image/heic' ? URL.createObjectURL(file) : null;
    scanning.fileName = original.name;
    stage.value = 'scanning';
    controller = new AbortController();

    let result;
    try {
        result = await sendScan(route('branches.sales-revenue.scan', props.branch.id), file, controller.signal);
    } catch (e) {
        clearPreview();
        stage.value = 'choose';

        if (e?.name !== 'AbortError') {
            scanError.value = 'The scan did not work. Please check your connection and try again.';
            toast('error', scanError.value);
        }
        return;
    } finally {
        controller = null;
    }

    clearPreview();

    if (result.status === 401 || result.status === 419) {
        await sessionExpired();
        router.visit(route('login'));
        return;
    }

    if (!result.ok || !result.data?.fields) {
        scanError.value = result.data?.message ?? 'The scan did not work. Please try again or type the form by hand.';
        toast('error', scanError.value);
        stage.value = 'choose';
        return;
    }

    applyScan(result.data);
    stage.value = 'form';
    toast('success', 'The form is filled in', 'Please check every value before you save.');
}

function cancelScan() {
    controller?.abort();
}

function applyScan(data) {
    applying = true;

    for (const key of SCAN_FIELDS) {
        const field = data.fields[key];

        if (!field) {
            continue;
        }

        if (key === 'customer_id') {
            if (field.value !== null && customerList.value.some((c) => c.id === field.value)) {
                form.customer_id = field.value;
            }
        } else if (key === 'gross_amount' || key === 'discount') {
            const cents = toCents(field.value);
            form[key] = cents === null ? '' : displayCents(cents);
        } else {
            form[key] = field.value ?? '';
        }

        marks[key] = { status: field.status, note: field.note };
    }

    form.invoice_scan_id = data.scan_id;
    form.clearErrors();
    scanResult.value = { scan_id: data.scan_id };
    photo.value = { image_url: data.image_url, mime: data.mime, original_name: scanning.fileName };

    // Show the hint only when that customer is not in the list.
    const hint = data.customer_hint;
    const known = hint?.name && customerList.value.some((c) => c.name.toLowerCase() === hint.name.toLowerCase());
    customerHint.value = hint && !known ? hint : null;

    nextTick(() => {
        applying = false;
    });
}

async function retake() {
    if (!scanResult.value) {
        return;
    }

    retaking.value = true;
    await deleteScan(route('invoice-scans.destroy', scanResult.value.scan_id));
    retaking.value = false;

    applying = true;
    form.reset();
    form.clearErrors();
    form.invoice_scan_id = null;
    for (const key of Object.keys(marks)) {
        delete marks[key];
    }
    customerHint.value = null;
    scanResult.value = null;
    photo.value = null;
    scanError.value = '';
    stage.value = 'choose';
    nextTick(() => {
        applying = false;
    });
}

/** Field helpers for the marks. */
const mark = (key) => marks[key]?.status ?? null;
const warnOf = (key) => (marks[key]?.status === 'check' ? (marks[key].note ?? 'Please check this value.') : '');
const hintOf = (key, fallback = '') => (marks[key] && marks[key].status !== 'check' && marks[key].note ? marks[key].note : fallback);

/* ------------------------------------------------------------------ */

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

    <div :class="photo && stage === 'form' ? 'grid items-start gap-6 lg:grid-cols-[minmax(0,48rem)_minmax(18rem,1fr)]' : 'max-w-3xl'">
        <!-- Invoice photo: above the form on small screens, on the right (sticky) on wide screens -->
        <aside v-if="photo && stage === 'form'" class="lg:sticky lg:top-20 lg:order-last">
            <InvoicePhoto
                :image-url="photo.image_url"
                :mime="photo.mime"
                :name="photo.original_name"
                :can-retake="!!scanResult"
                :busy="retaking"
                @retake="retake"
            />
        </aside>

        <div class="min-w-0">
            <ScanPanel
                v-if="stage === 'choose'"
                :max-mb="scanFeature.max_upload_mb"
                :error="scanError"
                @file="startScan"
                @manual="stage = 'form'"
            />

            <ScanProgress
                v-else-if="stage === 'scanning'"
                :preview-url="scanning.previewUrl"
                :file-name="scanning.fileName"
                @cancel="cancelScan"
            />

            <PageCard v-else :title="title" :icon="DollarSign">
                <template #actions>
                    <LinkButton :href="listUrl" size="sm">
                        <ArrowLeft class="size-4" aria-hidden="true" />
                        Back
                    </LinkButton>
                </template>

                <!-- After a scan -->
                <div
                    v-if="scanResult"
                    class="mb-6 flex gap-3 rounded-lg border border-info/15 bg-info-bg px-4 py-3 text-sm text-info"
                    role="status"
                >
                    <Info class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                    <p v-if="checkCount > 0">
                        The AI filled in this form from the invoice photo.
                        <strong>{{ checkCount }} field{{ checkCount === 1 ? '' : 's' }}</strong> need{{ checkCount === 1 ? 's' : '' }}
                        your check. They are marked orange.
                    </p>
                    <p v-else>The AI filled in this form from the invoice photo. No field needs a check. Please still read every value.</p>
                </div>

                <!-- Manual mode: the user can still go to the scan -->
                <div v-else-if="!isEdit && scanFeature.enabled" class="-mt-1 mb-5 flex justify-end">
                    <button
                        type="button"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded text-sm font-medium text-link hover:underline sm:min-h-0"
                        @click="stage = 'choose'"
                    >
                        <ScanLine class="size-4" aria-hidden="true" />
                        Scan an invoice instead
                    </button>
                </div>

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

                    <FormField
                        label="Customer"
                        for="customer_id"
                        required
                        :error="form.errors.customer_id"
                        :warning="warnOf('customer_id')"
                        :hint="hintOf('customer_id')"
                    >
                        <template #badge>
                            <span class="flex items-center gap-3">
                                <FieldMark :status="mark('customer_id')" />
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded text-sm font-medium text-link hover:underline"
                                    @click="openCustomerModal()"
                                >
                                    <UserPlus class="size-3.5" aria-hidden="true" />
                                    Add Customer
                                </button>
                            </span>
                        </template>
                        <SelectInput
                            id="customer_id"
                            v-model="form.customer_id"
                            :options="customerOptions"
                            placeholder="Select a customer"
                            :invalid="!!form.errors.customer_id"
                            :warn="mark('customer_id') === 'check'"
                        />
                        <p
                            v-if="customerHint"
                            class="rounded-md border border-orange-200 bg-orange-50/60 px-3 py-2 text-xs text-orange-900"
                        >
                            The invoice shows: <strong>{{ customerHint.name ?? '' }}</strong>
                            <template v-if="customerHint.tin"> {{ customerHint.tin }}</template>. This customer is not in your list.
                            <button
                                type="button"
                                class="ml-1 font-semibold text-link hover:underline"
                                @click="openCustomerModal({ name: customerHint.name, tin: customerHint.tin })"
                            >
                                Add this customer
                            </button>
                        </p>
                    </FormField>

                    <FormField
                        label="Date"
                        for="entry_date"
                        required
                        :error="form.errors.entry_date"
                        :warning="warnOf('entry_date')"
                        :hint="hintOf('entry_date')"
                    >
                        <template #badge><FieldMark :status="mark('entry_date')" /></template>
                        <TextInput
                            id="entry_date"
                            v-model="form.entry_date"
                            type="date"
                            :invalid="!!form.errors.entry_date"
                            :warn="mark('entry_date') === 'check'"
                        />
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

                    <FormField
                        label="Payment Method"
                        for="payment_method"
                        required
                        :error="form.errors.payment_method"
                        :warning="warnOf('payment_method')"
                        :hint="hintOf('payment_method')"
                    >
                        <template #badge><FieldMark :status="mark('payment_method')" /></template>
                        <SelectInput
                            id="payment_method"
                            v-model="form.payment_method"
                            :options="paymentOptions"
                            placeholder="Select a payment method"
                            :invalid="!!form.errors.payment_method"
                            :warn="mark('payment_method') === 'check'"
                        />
                    </FormField>

                    <FormField
                        label="Description"
                        for="description"
                        required
                        :error="form.errors.description"
                        :warning="warnOf('description')"
                        :hint="hintOf('description')"
                    >
                        <template #badge><FieldMark :status="mark('description')" /></template>
                        <TextInput
                            id="description"
                            v-model="form.description"
                            maxlength="255"
                            autocomplete="off"
                            :invalid="!!form.errors.description"
                            :warn="mark('description') === 'check'"
                        />
                    </FormField>

                    <FormField
                        label="Invoice No."
                        for="invoice_no"
                        required
                        :error="form.errors.invoice_no"
                        :warning="warnOf('invoice_no')"
                        :hint="hintOf('invoice_no')"
                    >
                        <template #badge><FieldMark :status="mark('invoice_no')" /></template>
                        <TextInput
                            id="invoice_no"
                            v-model="form.invoice_no"
                            maxlength="50"
                            autocomplete="off"
                            :invalid="!!form.errors.invoice_no"
                            :warn="mark('invoice_no') === 'check'"
                        />
                    </FormField>

                    <FormField
                        label="Gross Amount"
                        for="gross_amount"
                        required
                        :hint="hintOf('gross_amount', 'VAT-inclusive, before discount.')"
                        :error="form.errors.gross_amount"
                        :warning="warnOf('gross_amount')"
                    >
                        <template #badge><FieldMark :status="mark('gross_amount')" /></template>
                        <TextInput
                            id="gross_amount"
                            v-model="form.gross_amount"
                            inputmode="decimal"
                            autocomplete="off"
                            class="text-right tabular-nums"
                            :invalid="!!form.errors.gross_amount"
                            :warn="mark('gross_amount') === 'check'"
                            @blur="tidyMoney('gross_amount')"
                        />
                    </FormField>

                    <FormField
                        label="Discount"
                        for="discount"
                        :hint="hintOf('discount', 'A fixed amount off the gross, as shown on the receipt.')"
                        :error="form.errors.discount || (discountTooBig ? 'The discount cannot be more than the gross amount.' : '')"
                        :warning="warnOf('discount')"
                    >
                        <template #badge><FieldMark :status="mark('discount')" /></template>
                        <TextInput
                            id="discount"
                            v-model="form.discount"
                            inputmode="decimal"
                            autocomplete="off"
                            class="text-right tabular-nums"
                            :invalid="!!form.errors.discount || discountTooBig"
                            :warn="mark('discount') === 'check'"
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

                    <FormField
                        label="Vat %"
                        for="vat_rate"
                        required
                        :error="form.errors.vat_rate"
                        :warning="warnOf('vat_rate')"
                        :hint="hintOf('vat_rate')"
                    >
                        <template #badge><FieldMark :status="mark('vat_rate')" /></template>
                        <SelectInput
                            id="vat_rate"
                            v-model="form.vat_rate"
                            :options="vatOptions"
                            placeholder="Select a VAT rate"
                            :invalid="!!form.errors.vat_rate"
                            :warn="mark('vat_rate') === 'check'"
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

                    <p v-if="form.errors.invoice_scan_id" class="rounded-md bg-red-50 px-3 py-2 text-sm text-danger" role="alert">
                        {{ form.errors.invoice_scan_id }}
                    </p>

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
    </div>

    <AddCustomerModal
        :show="showCustomerModal"
        :initial="customerModalInitial"
        @close="showCustomerModal = false"
        @created="onCustomerCreated"
    />
</template>
