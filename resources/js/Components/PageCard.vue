<script setup>
defineProps({
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    icon: { type: [Object, Function], default: null },
    padded: { type: Boolean, default: true },
});
</script>

<template>
    <section class="rounded-card border border-card-border bg-white shadow-card">
        <header
            v-if="title || $slots.actions"
            class="flex flex-wrap items-center justify-between gap-3 border-b border-card-border px-5 py-4 sm:px-6"
        >
            <div class="flex min-w-0 items-center gap-3">
                <span
                    v-if="icon"
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-info-bg text-info"
                    aria-hidden="true"
                >
                    <component :is="icon" class="size-[18px]" />
                </span>
                <div class="min-w-0">
                    <h2 class="truncate text-base font-semibold text-slate-900">{{ title }}</h2>
                    <p v-if="subtitle" class="mt-0.5 text-sm text-slate-500">{{ subtitle }}</p>
                </div>
            </div>
            <div v-if="$slots.actions" class="flex items-center gap-2">
                <slot name="actions" />
            </div>
        </header>
        <div :class="padded ? 'p-5 sm:p-6' : ''">
            <slot />
        </div>
    </section>
</template>
