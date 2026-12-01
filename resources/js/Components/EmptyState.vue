<script setup>
import { Inbox } from 'lucide-vue-next';

defineProps({
    title: { type: String, required: true },
    text: { type: String, default: '' },
    icon: { type: [Object, Function], default: () => Inbox },
});
</script>

<template>
    <div class="flex flex-col items-center px-6 py-14 text-center">
        <span class="mb-4 flex size-14 items-center justify-center rounded-2xl bg-info-bg text-info" aria-hidden="true">
            <component :is="icon" class="size-7" />
        </span>
        <h3 class="text-base font-semibold text-slate-900">{{ title }}</h3>
        <p v-if="text" class="mt-1 max-w-sm text-sm text-slate-500">{{ text }}</p>
        <div v-if="$slots.default" class="mt-5">
            <slot />
        </div>
    </div>
</template>
