<script setup>
import { Head } from '@inertiajs/vue3';
import { ArrowLeft, DollarSign, MapPin, Store } from 'lucide-vue-next';
import Breadcrumbs from '@/Components/Breadcrumbs.vue';
import PageCard from '@/Components/PageCard.vue';
import Badge from '@/Components/Badge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import LinkButton from '@/Components/LinkButton.vue';
import Pagination from '@/Components/Pagination.vue';

defineProps({
    account: { type: Object, required: true },
    branches: { type: Object, required: true },
});
</script>

<template>
    <Head :title="`Branches - ${account.business_name}`" />

    <Breadcrumbs
        :items="[
            { label: 'Home', href: route('home') },
            { label: 'Business Accounts', href: route('business-accounts.index') },
            { label: account.business_name, href: route('business-accounts.branches.index', account.id) },
            { label: 'Branches' },
        ]"
    />

    <PageCard title="Branches" :subtitle="`${account.client_name} · ${account.business_name}`" :icon="Store" :padded="false">
        <template #actions>
            <LinkButton :href="route('business-accounts.index')" size="sm">
                <ArrowLeft class="size-4" aria-hidden="true" />
                Back
            </LinkButton>
        </template>

        <EmptyState v-if="branches.total === 0" :icon="Store" title="No branches yet" text="Branches of this account will show here." />
        <div v-else class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="border-b border-card-border bg-page">
                    <tr class="text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                        <th scope="col" class="px-5 py-3 sm:px-6">Branch Address</th>
                        <th scope="col" class="px-4 py-3 text-right">Sales Revenue Rows</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-card-border">
                    <tr v-for="branch in branches.data" :key="branch.id" class="transition-colors hover:bg-slate-100/70">
                        <td class="px-5 py-3.5 sm:px-6">
                            <span class="flex items-start gap-2 font-medium text-slate-900">
                                <MapPin class="mt-0.5 size-4 shrink-0 text-slate-400" aria-hidden="true" />
                                {{ branch.address }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-right text-slate-700 tabular-nums">{{ branch.sales_revenues_count }}</td>
                        <td class="px-4 py-3.5">
                            <Badge :tone="branch.is_active ? 'success' : 'neutral'">
                                {{ branch.is_active ? 'Active' : 'Inactive' }}
                            </Badge>
                        </td>
                        <td class="px-5 py-3.5 text-right sm:px-6">
                            <LinkButton
                                :href="route('branches.sales-revenue.index', branch.id)"
                                variant="secondary"
                                size="sm"
                                :aria-label="`Sales Revenue of ${branch.address}`"
                            >
                                <DollarSign class="size-4 text-action-edit" aria-hidden="true" />
                                Sales Revenue
                            </LinkButton>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :paginator="branches" />
    </PageCard>
</template>
