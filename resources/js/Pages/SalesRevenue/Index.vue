<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { DollarSign, Eye, Plus, RotateCcw, Search, SquarePen, Trash2, SearchX } from 'lucide-vue-next';
import Breadcrumbs from '@/Components/Breadcrumbs.vue';
import PageCard from '@/Components/PageCard.vue';
import Badge from '@/Components/Badge.vue';
import ActionButton from '@/Components/ActionButton.vue';
import EmptyState from '@/Components/EmptyState.vue';
import LinkButton from '@/Components/LinkButton.vue';
import Pagination from '@/Components/Pagination.vue';
import SelectInput from '@/Components/SelectInput.vue';
import Skeleton from '@/Components/Skeleton.vue';
import SortHeader from '@/Components/SortHeader.vue';
import TextInput from '@/Components/TextInput.vue';
import { confirm } from '@/lib/alert';
import { branchTrail } from '@/lib/breadcrumbs';
import { formatDate, formatMoney } from '@/lib/format';

const props = defineProps({
    branch: { type: Object, required: true },
    records: { type: Object, required: true },
    filters: { type: Object, required: true },
    orderStatuses: { type: Array, required: true },
});

const state = reactive({
    search: props.filters.search,
    date_from: props.filters.date_from,
    date_to: props.filters.date_to,
    status: props.filters.status,
});

const statusOptions = computed(() => [
    { value: '', label: 'All statuses' },
    ...props.orderStatuses.map((s) => ({ value: s, label: s })),
]);

const hasFilters = computed(() => Boolean(state.search || state.date_from || state.date_to || state.status));

const statusTone = { Completed: 'success', Pending: 'warning', Cancelled: 'danger' };

const indexUrl = computed(() => route('branches.sales-revenue.index', props.branch.id));

/** Query string: only values that are set. Sort is kept from the current page. */
function query(extra = {}) {
    const params = {
        search: state.search,
        date_from: state.date_from,
        date_to: state.date_to,
        status: state.status,
        sort: props.filters.sort,
        direction: props.filters.direction,
        ...extra,
    };

    if (params.sort === 'date' && params.direction === 'desc') {
        delete params.sort;
        delete params.direction;
    }

    return Object.fromEntries(Object.entries(params).filter(([, v]) => v !== '' && v !== null && v !== undefined));
}

function load(extra = {}) {
    router.get(indexUrl.value, query(extra), { preserveState: true, preserveScroll: true, replace: true });
}

function sortBy(column) {
    const direction = props.filters.sort === column && props.filters.direction === 'asc' ? 'desc' : 'asc';
    load({ sort: column, direction });
}

function resetFilters() {
    state.search = '';
    state.date_from = '';
    state.date_to = '';
    state.status = '';
    load();
}

// Search: wait until the user stops typing.
let timer = null;
watch(
    () => state.search,
    () => {
        clearTimeout(timer);
        timer = setTimeout(() => load(), 350);
    },
);
watch(() => [state.date_from, state.date_to, state.status], () => load());

// Skeleton rows while a list request (search, sort, filter, page) runs.
const loading = ref(false);
const removeStart = router.on('start', (event) => {
    const visit = event.detail.visit;
    if (visit.method === 'get' && visit.url.pathname === new URL(indexUrl.value, window.location.origin).pathname) {
        loading.value = true;
    }
});
const removeFinish = router.on('finish', () => {
    loading.value = false;
});
onBeforeUnmount(() => {
    clearTimeout(timer);
    removeStart();
    removeFinish();
});

async function destroy(row) {
    const ok = await confirm({
        title: 'Delete this sales revenue?',
        text: `Invoice ${row.invoice_no} will be removed from the list.`,
        confirmText: 'Delete',
        danger: true,
    });

    if (ok) {
        router.delete(route('branches.sales-revenue.destroy', [props.branch.id, row.id]), { preserveScroll: true });
    }
}

const columns = [
    { key: 'date', label: 'Date' },
    { key: 'invoice_no', label: 'Invoice No.' },
    { key: 'customer', label: 'Customer' },
    { key: 'description', label: 'Description' },
    { key: 'payment_method', label: 'Payment Method' },
    { key: 'order_status', label: 'Order Status' },
    { key: 'amount', label: 'Amount after discount', align: 'right' },
    { key: 'vat', label: 'Total Vat', align: 'right' },
    { key: 'net', label: 'Net Of Vat', align: 'right' },
];
</script>

<template>
    <Head title="Sales Revenue" />

    <Breadcrumbs :items="branchTrail(branch).slice(0, -1).concat([{ label: 'Sales Revenue' }])" />

    <PageCard title="Sales Revenue" :subtitle="branch.address" :icon="DollarSign" :padded="false">
        <template #actions>
            <LinkButton :href="route('branches.sales-revenue.create', branch.id)" size="sm">
                <Plus class="size-4" aria-hidden="true" />
                Add Sales Revenue
            </LinkButton>
        </template>

        <!-- Search and filters -->
        <div class="grid gap-3 border-b border-card-border px-5 py-4 sm:px-6 md:grid-cols-2 xl:grid-cols-[minmax(0,1.6fr)_repeat(3,minmax(0,1fr))_auto]">
            <div class="relative md:col-span-2 xl:col-span-1">
                <label for="search" class="sr-only">Search</label>
                <Search class="pointer-events-none absolute top-1/2 left-3 z-10 size-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                <TextInput id="search" v-model="state.search" type="search" placeholder="Search invoice no., description or customer" class="pl-9!" />
            </div>
            <div>
                <label for="date_from" class="sr-only">Date from</label>
                <TextInput id="date_from" v-model="state.date_from" type="date" title="Date from" />
            </div>
            <div>
                <label for="date_to" class="sr-only">Date to</label>
                <TextInput id="date_to" v-model="state.date_to" type="date" title="Date to" />
            </div>
            <div>
                <label for="status" class="sr-only">Order status</label>
                <SelectInput id="status" v-model="state.status" :options="statusOptions" />
            </div>
            <button
                v-if="hasFilters"
                type="button"
                class="inline-flex h-input items-center justify-center gap-1.5 rounded-input px-3 text-sm font-medium text-slate-600 hover:bg-slate-100"
                @click="resetFilters"
            >
                <RotateCcw class="size-4" aria-hidden="true" />
                Reset
            </button>
        </div>

        <EmptyState
            v-if="records.total === 0 && !loading && !hasFilters"
            :icon="DollarSign"
            title="No sales revenue yet"
            text="Add the first sales revenue of this branch."
        >
            <LinkButton :href="route('branches.sales-revenue.create', branch.id)">
                <Plus class="size-4" aria-hidden="true" />
                Add Sales Revenue
            </LinkButton>
        </EmptyState>

        <EmptyState
            v-else-if="records.total === 0 && !loading"
            :icon="SearchX"
            title="No results"
            text="No sales revenue matches your search or filters."
        >
            <button type="button" class="font-medium text-link hover:underline" @click="resetFilters">Clear search and filters</button>
        </EmptyState>

        <template v-else>
            <!-- Phone and tablet: one card for each row (no side scroll). -->
            <ul v-if="loading" class="divide-y divide-card-border lg:hidden" aria-busy="true">
                <li v-for="n in 4" :key="n" class="space-y-2.5 px-5 py-4">
                    <Skeleton width="8rem" height="0.9rem" />
                    <Skeleton width="12rem" height="0.75rem" />
                    <Skeleton width="6rem" height="0.75rem" />
                </li>
            </ul>
            <ul v-else class="divide-y divide-card-border lg:hidden">
                <li v-for="row in records.data" :key="row.id" class="px-5 py-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <Link
                                :href="route('branches.sales-revenue.show', [branch.id, row.id])"
                                class="font-semibold break-all text-link hover:underline"
                            >
                                {{ row.invoice_no }}
                            </Link>
                            <p class="mt-0.5 text-sm text-slate-500">{{ formatDate(row.entry_date) }} · {{ row.payment_method }}</p>
                        </div>
                        <Badge :tone="statusTone[row.order_status] ?? 'neutral'">{{ row.order_status }}</Badge>
                    </div>
                    <p class="mt-2 text-sm font-medium break-words text-slate-900">{{ row.customer }}</p>
                    <p v-if="row.description" class="mt-0.5 line-clamp-2 text-sm break-words text-slate-600">{{ row.description }}</p>
                    <div class="mt-3 flex items-end justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-base font-semibold text-slate-900 tabular-nums">{{ formatMoney(row.amount_after_discount) }}</p>
                            <p class="text-xs text-slate-500 tabular-nums">
                                VAT {{ formatMoney(row.total_vat) }} · Net {{ formatMoney(row.net_of_vat) }}
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-0.5">
                            <ActionButton
                                :icon="Eye"
                                tone="view"
                                :label="`View invoice ${row.invoice_no}`"
                                :href="route('branches.sales-revenue.show', [branch.id, row.id])"
                            />
                            <ActionButton
                                :icon="SquarePen"
                                tone="edit"
                                :label="`Edit invoice ${row.invoice_no}`"
                                :href="route('branches.sales-revenue.edit', [branch.id, row.id])"
                            />
                            <ActionButton :icon="Trash2" tone="delete" :label="`Delete invoice ${row.invoice_no}`" @click="destroy(row)" />
                        </div>
                    </div>
                </li>
            </ul>

            <!-- Desktop: table. -->
            <div class="hidden overflow-x-auto lg:block">
                <table class="min-w-full text-sm">
                    <thead class="border-b border-card-border bg-page">
                        <tr>
                            <SortHeader
                                v-for="col in columns"
                                :key="col.key"
                                :column="col.key"
                                :label="col.label"
                                :align="col.align"
                                :sort="filters.sort"
                                :direction="filters.direction"
                                @sort="sortBy"
                            />
                            <th scope="col" class="px-4 py-3 text-right text-xs font-semibold tracking-wide text-slate-500 uppercase">
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody v-if="loading" class="divide-y divide-card-border" aria-busy="true">
                        <tr v-for="n in 6" :key="n">
                            <td v-for="c in 10" :key="c" class="px-4 py-4">
                                <Skeleton :width="c === 4 ? '9rem' : '4.5rem'" height="0.8rem" />
                            </td>
                        </tr>
                    </tbody>

                    <tbody v-else class="divide-y divide-card-border">
                        <tr v-for="row in records.data" :key="row.id" class="transition-colors hover:bg-slate-100/70">
                            <td class="px-4 py-3 whitespace-nowrap text-slate-700">{{ formatDate(row.entry_date) }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <Link
                                    :href="route('branches.sales-revenue.show', [branch.id, row.id])"
                                    class="font-medium text-link hover:underline"
                                >
                                    {{ row.invoice_no }}
                                </Link>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-700">{{ row.customer }}</td>
                            <td class="max-w-[16rem] truncate px-4 py-3 text-slate-700" :title="row.description">{{ row.description }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-slate-700">{{ row.payment_method }}</td>
                            <td class="px-4 py-3">
                                <Badge :tone="statusTone[row.order_status] ?? 'neutral'">{{ row.order_status }}</Badge>
                            </td>
                            <td class="px-4 py-3 text-right font-medium whitespace-nowrap text-slate-900 tabular-nums">
                                {{ formatMoney(row.amount_after_discount) }}
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap text-slate-700 tabular-nums">{{ formatMoney(row.total_vat) }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap text-slate-700 tabular-nums">{{ formatMoney(row.net_of_vat) }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-0.5">
                                    <ActionButton
                                        :icon="Eye"
                                        tone="view"
                                        :label="`View invoice ${row.invoice_no}`"
                                        :href="route('branches.sales-revenue.show', [branch.id, row.id])"
                                    />
                                    <ActionButton
                                        :icon="SquarePen"
                                        tone="edit"
                                        :label="`Edit invoice ${row.invoice_no}`"
                                        :href="route('branches.sales-revenue.edit', [branch.id, row.id])"
                                    />
                                    <ActionButton :icon="Trash2" tone="delete" :label="`Delete invoice ${row.invoice_no}`" @click="destroy(row)" />
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>

        <Pagination :paginator="records" />
    </PageCard>
</template>
