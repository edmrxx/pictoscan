<script setup>
import { CircleAlert, Sparkles } from 'lucide-vue-next';

/**
 * Mark next to a field label after an AI scan.
 * status: 'ai' (green "AI read") | 'check' (orange "Check") | 'default' (gray "Default")
 */
defineProps({
    status: { type: String, default: null },
});
</script>

<template>
    <span
        v-if="status === 'ai'"
        class="inline-flex items-center gap-1 rounded-full bg-success-bg px-2 py-0.5 text-[11px] font-semibold text-success ring-1 ring-success/15 ring-inset"
    >
        <Sparkles class="size-3" aria-hidden="true" />
        AI read
    </span>
    <span
        v-else-if="status === 'check'"
        class="inline-flex items-center gap-1 rounded-full bg-orange-50 px-2 py-0.5 text-[11px] font-semibold text-orange-800 ring-1 ring-orange-300/60 ring-inset"
    >
        <CircleAlert class="size-3" aria-hidden="true" />
        Check
    </span>
    <span
        v-else-if="status === 'default'"
        class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 ring-1 ring-slate-400/20 ring-inset"
    >
        Default
    </span>
</template>
