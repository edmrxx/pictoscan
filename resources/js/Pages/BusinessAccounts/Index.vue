<script setup>
import { reactive } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { Building2, ChevronRight, Store } from 'lucide-vue-next';
import Breadcrumbs from '@/Components/Breadcrumbs.vue';
import PageCard from '@/Components/PageCard.vue';
import Badge from '@/Components/Badge.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';

defineProps({
    accounts: { type: Object, required: true },
});

// Logos that did not load: show the first letter instead.
const broken = reactive({});

function initial(name) {
    return (name?.trim().charAt(0) || '?').toUpperCase();
}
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

        <!-- One card for each account. 1 column on phones, up to 4 on wide screens. -->
        <ul v-else class="grid gap-4 p-4 sm:grid-cols-2 sm:p-6 lg:grid-cols-3 2xl:grid-cols-4">
            <li v-for="account in accounts.data" :key="account.id" class="min-w-0">
                <Link
                    :href="route('business-accounts.branches.index', account.id)"
                    :aria-label="`View branches of ${account.business_name}`"
                    class="group flex h-full flex-col overflow-hidden rounded-card border border-card-border bg-white shadow-card transition hover:-translate-y-0.5 hover:border-link/40 hover:shadow-elevated focus-visible:ring-4 focus-visible:ring-link/20 focus-visible:outline-none"
                >
                    <!-- Logo: the full image shows on a white area. -->
                    <div class="flex h-40 items-center justify-center border-b border-card-border bg-white p-5 sm:h-44">
                        <img
                            v-if="account.logo_url && !broken[account.id]"
                            :src="account.logo_url"
                            :alt="`${account.business_name} logo`"
                            class="max-h-full max-w-full object-contain transition-transform duration-300 group-hover:scale-[1.03]"
                            loading="lazy"
                            decoding="async"
                            @error="broken[account.id] = true"
                        />
                        <span
                            v-else
                            class="flex size-20 items-center justify-center rounded-2xl bg-primary text-3xl font-bold text-white"
                            aria-hidden="true"
                        >
                            {{ initial(account.business_name) }}
                        </span>
                    </div>

                    <div class="flex flex-1 items-center gap-3 p-4">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold break-words text-slate-900 group-hover:text-link">{{ account.business_name }}</p>
                            <p class="mt-0.5 text-sm break-words text-slate-500">{{ account.client_name }}</p>
                            <div class="mt-2.5 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                <Badge :tone="account.is_active ? 'success' : 'neutral'">
                                    {{ account.is_active ? 'Active' : 'Inactive' }}
                                </Badge>
                                <span class="inline-flex items-center gap-1 tabular-nums">
                                    <Store class="size-3.5" aria-hidden="true" />
                                    {{ account.branches_count }} {{ account.branches_count === 1 ? 'branch' : 'branches' }}
                                </span>
                            </div>
                        </div>
                        <ChevronRight
                            class="size-5 shrink-0 text-slate-400 transition-transform group-hover:translate-x-0.5 group-hover:text-link"
                            aria-hidden="true"
                        />
                    </div>
                </Link>
            </li>
        </ul>

        <Pagination :paginator="accounts" />
    </PageCard>
</template>
