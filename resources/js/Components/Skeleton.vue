<script setup>
defineProps({
    width: { type: String, default: '100%' },
    height: { type: String, default: '1rem' },
    rounded: { type: String, default: '6px' },
});
</script>

<template>
    <div
        class="animate-pulse bg-gradient-to-r from-slate-200/80 via-slate-100 to-slate-200/80"
        :style="{ width, height, borderRadius: rounded }"
        aria-hidden="true"
    />
</template>
