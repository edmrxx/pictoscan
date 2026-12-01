<script setup>
import { Link } from '@inertiajs/vue3';

/**
 * Icon-only table action. Always give a label (used as aria-label and tooltip).
 * tone: 'view' (blue) | 'edit' (green) | 'delete' (red) | 'warning' (orange)
 * With href it is a link. Without href it is a button (listen to @click).
 */
defineProps({
    icon: { type: [Object, Function], required: true },
    label: { type: String, required: true },
    tone: { type: String, default: 'view' },
    href: { type: String, default: null },
});

const tones = {
    view: 'text-action-view hover:bg-action-view/10',
    edit: 'text-action-edit hover:bg-action-edit/10',
    delete: 'text-action-delete hover:bg-action-delete/10',
    warning: 'text-action-warning hover:bg-action-warning/10',
};
</script>

<template>
    <component
        :is="href ? Link : 'button'"
        :href="href ?? undefined"
        :type="href ? undefined : 'button'"
        :aria-label="label"
        :title="label"
        :class="['inline-flex size-8 items-center justify-center rounded-md transition-colors', tones[tone] ?? tones.view]"
    >
        <component :is="icon" class="size-4" aria-hidden="true" />
    </component>
</template>
