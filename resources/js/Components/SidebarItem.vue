<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    item: { type: Object, required: true },
    collapsed: { type: Boolean, default: false },
});

const emit = defineEmits(['action']);

// item.active: optional list of route patterns that also mark this item as active.
const active = computed(
    () => !props.item.action && (props.item.active ?? [props.item.route]).some((pattern) => route().current(pattern)),
);

const classes = computed(() => [
    'group relative flex h-10 w-full items-center gap-3 rounded-lg px-3 text-sm font-medium transition-colors duration-200',
    'focus-visible:outline-2 focus-visible:outline-offset-0 focus-visible:outline-white/70',
    props.collapsed ? 'lg:justify-center lg:px-0' : '',
    active.value
        ? 'bg-sidebar-active text-white shadow-[inset_0_0_0_1px_rgb(255_255_255/0.06)]'
        : 'text-sidebar-text hover:bg-sidebar-hover hover:text-white',
]);
</script>

<template>
    <button
        v-if="item.action"
        type="button"
        :class="classes"
        :title="collapsed ? item.label : undefined"
        :aria-label="item.label"
        @click="emit('action', item)"
    >
        <component :is="item.icon" class="size-[18px] shrink-0" aria-hidden="true" />
        <span :class="['truncate', collapsed ? 'lg:sr-only' : '']">{{ item.label }}</span>
    </button>

    <Link
        v-else
        :href="route(item.route)"
        :class="classes"
        :title="collapsed ? item.label : undefined"
        :aria-current="active ? 'page' : undefined"
    >
        <span
            v-if="active"
            class="absolute top-1/2 left-0 h-5 w-[3px] -translate-y-1/2 rounded-r-full bg-link"
            aria-hidden="true"
        />
        <component :is="item.icon" class="size-[18px] shrink-0" aria-hidden="true" />
        <span :class="['truncate', collapsed ? 'lg:sr-only' : '']">{{ item.label }}</span>
    </Link>
</template>
