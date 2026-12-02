<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ChevronRight, DollarSign, MapPin, Store } from 'lucide-vue-next';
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
        <!-- Phone: one tappable card for each branch (no side scroll). -->
        <ul v-else-if="branches.data.length" class="divide-y divide-card-border md:hidden">
            <li v-for="branch in branches.data" :key="branch.id">
                <Link
                    :href="route('branches.sales-revenue.index', branch.id)"
                    class="flex items-center gap-3 px-5 py-4 transition-colors hover:bg-slate-100/70 active:bg-slate-100"
                    :aria-label="`Sales Revenue of ${branch.address}`"
                >
                    <MapPin class="size-5 shrink-0 self-start text-slate-400" aria-hidden="true" />
                    <div class="min-w-0 flex-1">
                        <p class="font-medium break-words text-slate-900">{{ branch.address }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                            <Badge :tone="branch.is_active ? 'success' : 'neutral'">
                                {{ branch.is_active ? 'Active' : 'Inactive' }}
                            </Badge>
                            <span class="tabular-nums">{{ branch.sales_revenues_count }} sales revenue rows</span>
                        </div>
                    </div>
                    <ChevronRight class="size-5 shrink-0 text-slate-400" aria-hidden="true" />
                </Link>
            </li>
        </ul>

        <!-- Tablet and desktop: table. -->
        <div v-if="branches.total > 0" class="hidden overflow-x-auto md:block">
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
                            <Link
                                :href="route('branches.sales-revenue.index', branch.id)"
                                class="flex items-start gap-2 font-medium text-slate-900 hover:text-link hover:underline"
                            >
                                <MapPin class="mt-0.5 size-4 shrink-0 text-slate-400" aria-hidden="true" />
                                {{ branch.address }}
                            </Link>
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
