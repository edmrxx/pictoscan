<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import { Clock, Info, LayoutDashboard, Package, Receipt, TrendingUp } from 'lucide-vue-next';
import Breadcrumbs from '@/Components/Breadcrumbs.vue';
import PageCard from '@/Components/PageCard.vue';
import Skeleton from '@/Components/Skeleton.vue';

defineProps({
    lastLoginAt: { type: String, default: null },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);

const hour = new Date().getHours();
const greeting = hour < 12 ? 'Good morning' : hour < 18 ? 'Good afternoon' : 'Good evening';

const summaries = [
    { label: 'Sales Revenue', icon: TrendingUp, tone: 'bg-success-bg text-success' },
    { label: 'Invoices', icon: Receipt, tone: 'bg-info-bg text-info' },
    { label: 'Inventory Items', icon: Package, tone: 'bg-warning-bg text-warning' },
];
</script>

<template>
    <Head title="Dashboard" />

    <Breadcrumbs :items="[{ label: 'Home', href: route('home') }, { label: 'Dashboard' }]" />

    <div class="space-y-6">
        <!-- Welcome card -->
        <section
            class="relative overflow-hidden rounded-card border border-card-border bg-gradient-to-br from-primary to-[#26375F] p-6 text-white shadow-card sm:p-8"
        >
            <div class="pointer-events-none absolute -top-16 -right-16 size-56 rounded-full bg-white/5" aria-hidden="true" />
            <div class="pointer-events-none absolute -right-4 -bottom-24 size-56 rounded-full bg-link/20 blur-2xl" aria-hidden="true" />
            <div class="relative">
                <p class="text-sm font-medium text-sidebar-text">{{ greeting }},</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">{{ user?.name }}</h1>
                <p class="mt-4 inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-xs font-medium text-sidebar-text ring-1 ring-white/10">
                    <Clock class="size-3.5" aria-hidden="true" />
                    <span v-if="lastLoginAt">Last sign-in: {{ lastLoginAt }} (Asia/Manila)</span>
                    <span v-else>This is your first sign-in.</span>
                </p>
            </div>
        </section>

        <!-- Summary placeholders -->
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <div
                v-for="card in summaries"
                :key="card.label"
                class="rounded-card border border-card-border bg-white p-5 shadow-card"
            >
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-slate-500">{{ card.label }}</p>
                    <span :class="['flex size-9 items-center justify-center rounded-lg', card.tone]" aria-hidden="true">
                        <component :is="card.icon" class="size-[18px]" />
                    </span>
                </div>
                <div class="mt-4 space-y-2.5">
                    <Skeleton width="55%" height="1.75rem" />
                    <Skeleton width="35%" height="0.75rem" />
                </div>
            </div>
        </div>

        <PageCard title="Overview" :icon="LayoutDashboard">
            <div class="flex items-start gap-3 rounded-lg bg-info-bg px-4 py-3 text-sm text-info">
                <Info class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                <p>Dashboard data will be added in a later phase.</p>
            </div>
            <div class="mt-5 space-y-3">
                <Skeleton height="0.875rem" width="90%" />
                <Skeleton height="0.875rem" width="75%" />
                <Skeleton height="0.875rem" width="60%" />
            </div>
        </PageCard>
    </div>
</template>
