<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { ArrowLeft, DollarSign, SquarePen } from 'lucide-vue-next';
import Badge from '@/Components/Badge.vue';
import Breadcrumbs from '@/Components/Breadcrumbs.vue';
import FormField from '@/Components/FormField.vue';
import InvoicePhoto from '@/Components/InvoiceScan/InvoicePhoto.vue';
import LinkButton from '@/Components/LinkButton.vue';
import PageCard from '@/Components/PageCard.vue';
import TextInput from '@/Components/TextInput.vue';
import { branchTrail } from '@/lib/breadcrumbs';
import { formatDate, formatMoney } from '@/lib/format';

const props = defineProps({
    branch: { type: Object, required: true },
    record: { type: Object, required: true },
    scan: { type: Object, default: null }, // invoice photo, when the record came from a scan
});

const account = computed(() => props.branch.business_account);

// Same order and labels as the form, all read-only.
const fields = computed(() => [
    { id: 'client_name', label: 'Client Name', value: account.value.client_name },
    { id: 'business_name', label: 'Business Name', value: account.value.business_name },
    { id: 'branch_address', label: 'Branch Address', value: props.branch.address },
    { id: 'customer', label: 'Customer', value: props.record.customer?.name ?? '' },
    { id: 'entry_date', label: 'Date', value: formatDate(props.record.entry_date) },
    { id: 'tin', label: 'TIN', value: props.record.customer?.tin ?? '' },
    { id: 'address', label: 'Address', value: props.record.customer?.address ?? '' },
    { id: 'order_status', label: 'Order Status', value: props.record.order_status },
    { id: 'payment_method', label: 'Payment Method', value: props.record.payment_method },
    { id: 'description', label: 'Description', value: props.record.description },
    { id: 'invoice_no', label: 'Invoice No.', value: props.record.invoice_no },
    { id: 'gross_amount', label: 'Gross Amount', value: formatMoney(props.record.gross_amount), money: true },
    { id: 'discount', label: 'Discount', value: formatMoney(props.record.discount), money: true },
    { id: 'amount_after_discount', label: 'Amount after discount', value: formatMoney(props.record.amount_after_discount), money: true, strong: true },
]);
</script>

<template>
    <Head :title="`Invoice ${record.invoice_no}`" />

    <Breadcrumbs :items="branchTrail(branch, [{ label: `Invoice ${record.invoice_no}` }])" />

    <div :class="scan ? 'grid items-start gap-6 lg:grid-cols-[minmax(0,48rem)_minmax(18rem,1fr)]' : 'max-w-3xl'">
        <aside v-if="scan" class="lg:sticky lg:top-20 lg:order-last">
            <InvoicePhoto :image-url="scan.image_url" :mime="scan.mime" :name="scan.original_name" />
        </aside>

        <PageCard class="min-w-0" title="View Sales Revenue" :subtitle="`Invoice ${record.invoice_no}`" :icon="DollarSign">
            <template #actions>
                <LinkButton :href="route('branches.sales-revenue.edit', [branch.id, record.id])" variant="secondary" size="sm">
                    <SquarePen class="size-4 text-action-edit" aria-hidden="true" />
                    Edit
                </LinkButton>
                <LinkButton :href="route('branches.sales-revenue.index', branch.id)" size="sm">
                    <ArrowLeft class="size-4" aria-hidden="true" />
                    Back
                </LinkButton>
            </template>

            <div class="space-y-5">
                <FormField v-for="field in fields" :key="field.id" :label="field.label" :for="`view_${field.id}`">
                    <TextInput
                        :id="`view_${field.id}`"
                        :model-value="field.value"
                        readonly
                        :class="[field.money ? 'text-right tabular-nums' : '', field.strong ? 'font-semibold' : '']"
                    />
                </FormField>

                <FormField label="Vat %" for="view_vat_rate">
                    <TextInput id="view_vat_rate" :model-value="`${record.vat_rate}%`" readonly />
                    <p class="flex items-center gap-2 pt-1 text-xs text-slate-500">
                        Recorded as:
                        <Badge tone="success">{{ record.vat_type }}</Badge>
                    </p>
                </FormField>

                <div class="grid gap-5 sm:grid-cols-2">
                    <FormField label="Total Vat" for="view_total_vat">
                        <TextInput id="view_total_vat" :model-value="formatMoney(record.total_vat)" readonly class="text-right tabular-nums" />
                    </FormField>
                    <FormField label="Net Of Vat" for="view_net_of_vat">
                        <TextInput id="view_net_of_vat" :model-value="formatMoney(record.net_of_vat)" readonly class="text-right tabular-nums" />
                    </FormField>
                </div>

                <dl class="grid gap-3 rounded-lg border border-card-border bg-page px-4 py-3 text-xs text-slate-500 sm:grid-cols-2">
                    <div>
                        <dt class="font-medium text-slate-600">Created</dt>
                        <dd>{{ record.created_at }}<template v-if="record.created_by"> by {{ record.created_by }}</template></dd>
                    </div>
                    <div>
                        <dt class="font-medium text-slate-600">Source</dt>
                        <dd>{{ record.entry_source === 'scan' ? 'AI invoice scan, checked by the user' : 'Typed by hand' }}</dd>
                    </div>
                    <div v-if="record.updated_by">
                        <dt class="font-medium text-slate-600">Last updated</dt>
                        <dd>{{ record.updated_at }} by {{ record.updated_by }}</dd>
                    </div>
                </dl>
            </div>
        </PageCard>
    </div>
</template>
