<script setup>
import { LoaderCircle } from 'lucide-vue-next';

defineProps({
    type: { type: String, default: 'submit' },
    loading: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    block: { type: Boolean, default: false },
    loadingText: { type: String, default: '' },
});
</script>

<template>
    <button
        :type="type"
        :disabled="disabled || loading"
        :aria-busy="loading ? 'true' : undefined"
        :class="[
            'inline-flex h-11 items-center sm:h-input justify-center gap-2 rounded-input bg-primary px-5 text-sm font-semibold text-white shadow-sm transition',
            'hover:bg-primary-hover active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-70',
            block ? 'w-full' : '',
        ]"
    >
        <LoaderCircle v-if="loading" class="size-4 animate-spin" aria-hidden="true" />
        <span>
            <template v-if="loading && loadingText">{{ loadingText }}</template>
            <slot v-else />
        </span>
    </button>
</template>
