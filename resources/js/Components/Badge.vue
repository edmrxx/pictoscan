<script setup>
/**
 * tone: 'success' | 'warning' | 'info' | 'danger' | 'neutral'
 */
defineProps({
    tone: { type: String, default: 'neutral' },
});

const tones = {
    success: 'bg-success-bg text-success ring-success/15',
    warning: 'bg-warning-bg text-warning ring-warning/15',
    info: 'bg-info-bg text-info ring-info/15',
    danger: 'bg-red-50 text-red-700 ring-red-600/15',
    neutral: 'bg-slate-100 text-slate-700 ring-slate-500/15',
};
</script>

<template>
    <span
        :class="[
            'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold whitespace-nowrap ring-1 ring-inset',
            tones[tone] ?? tones.neutral,
        ]"
    >
        <slot />
    </span>
</template>
