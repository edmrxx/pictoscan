<script setup>
import { Link } from '@inertiajs/vue3';
import { ChevronRight, House } from 'lucide-vue-next';

/**
 * items: [{ label: 'Home', href: route('home') }, { label: 'Dashboard' }]
 * The last item is the current page (no link).
 */
defineProps({
    items: { type: Array, required: true },
});
</script>

<template>
    <nav aria-label="Breadcrumb" class="mb-5">
        <ol class="flex flex-wrap items-center gap-x-1.5 gap-y-1 text-sm">
            <li v-for="(item, index) in items" :key="index" class="flex min-w-0 items-center gap-1.5">
                <ChevronRight v-if="index > 0" class="size-3.5 shrink-0 text-slate-400" aria-hidden="true" />
                <Link
                    v-if="item.href && index < items.length - 1"
                    :href="item.href"
                    :title="item.label"
                    class="inline-flex max-w-[18rem] items-center gap-1 truncate rounded font-medium text-link hover:underline"
                >
                    <House v-if="index === 0" class="size-3.5 shrink-0" aria-hidden="true" />
                    <span class="truncate">{{ item.label }}</span>
                </Link>
                <span
                    v-else
                    :title="item.label"
                    class="max-w-[18rem] truncate text-slate-500"
                    :aria-current="index === items.length - 1 ? 'page' : undefined"
                >
                    {{ item.label }}
                </span>
            </li>
        </ol>
    </nav>
</template>
