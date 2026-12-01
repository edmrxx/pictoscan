<script setup>
import { Head } from '@inertiajs/vue3';
import { Building2, GitBranch } from 'lucide-vue-next';
import Breadcrumbs from '@/Components/Breadcrumbs.vue';
import PageCard from '@/Components/PageCard.vue';
import Badge from '@/Components/Badge.vue';
import ActionButton from '@/Components/ActionButton.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';

defineProps({
    accounts: { type: Object, required: true },
});
</script>

<template>
    <Head title="Business Accounts" />

    <Breadcrumbs :items="[{ label: 'Home', href: route('home') }, { label: 'Business Accounts' }]" />

    <PageCard title="Business Accounts" subtitle="Select a business account to see its branches." :icon="Building2" :padded="false">
        <EmptyState
            v-if="accounts.total === 0"
            :icon="Building2"
            title="No business accounts yet"
            text="Business accounts will show here when they are added."
        />
        <div v-else class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="border-b border-card-border bg-page">
                    <tr class="text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                        <th scope="col" class="px-5 py-3 sm:px-6">Client Name</th>
                        <th scope="col" class="px-4 py-3">Business Name</th>
                        <th scope="col" class="px-4 py-3 text-right">Branches</th>
                        <th scope="col" class="px-4 py-3">Status</th>
                        <th scope="col" class="px-5 py-3 text-right sm:px-6">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-card-border">
                    <tr v-for="account in accounts.data" :key="account.id" class="transition-colors hover:bg-slate-100/70">
                        <td class="px-5 py-3.5 font-medium text-slate-900 sm:px-6">{{ account.client_name }}</td>
                        <td class="px-4 py-3.5 text-slate-700">{{ account.business_name }}</td>
                        <td class="px-4 py-3.5 text-right text-slate-700 tabular-nums">{{ account.branches_count }}</td>
                        <td class="px-4 py-3.5">
                            <Badge :tone="account.is_active ? 'success' : 'neutral'">
                                {{ account.is_active ? 'Active' : 'Inactive' }}
                            </Badge>
                        </td>
                        <td class="px-5 py-3.5 text-right sm:px-6">
                            <ActionButton
                                :icon="GitBranch"
                                tone="view"
                                :label="`View branches of ${account.business_name}`"
                                :href="route('business-accounts.branches.index', account.id)"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :paginator="accounts" />
    </PageCard>
</template>
