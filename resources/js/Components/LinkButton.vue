<script setup>
import { Link } from '@inertiajs/vue3';

/**
 * A link that looks like a button.
 * variant: 'primary' (dark navy) | 'secondary' (light)
 */
defineProps({
    href: { type: String, required: true },
    variant: { type: String, default: 'primary' },
    size: { type: String, default: 'md' },
});
</script>

<template>
    <Link
        :href="href"
        :class="[
            'inline-flex shrink-0 items-center justify-center gap-2 rounded-input font-semibold whitespace-nowrap transition active:scale-[0.99]',
            size === 'sm' ? 'h-11 px-3 text-sm sm:h-9' : 'h-11 px-5 text-sm sm:h-input',
            variant === 'primary'
                ? 'bg-primary text-white shadow-sm hover:bg-primary-hover'
                : 'border border-input-border bg-white text-slate-700 hover:bg-slate-50',
        ]"
    >
        <slot />
    </Link>
</template>
