<script setup>
import { computed } from 'vue';
import { ArrowDown, ArrowUp, ChevronsUpDown } from 'lucide-vue-next';

/**
 * Clickable table header. Emits "sort" with the column key.
 */
const props = defineProps({
    column: { type: String, required: true },
    label: { type: String, required: true },
    sort: { type: String, required: true },
    direction: { type: String, required: true },
    align: { type: String, default: 'left' },
});

defineEmits(['sort']);

const active = computed(() => props.sort === props.column);
const ariaSort = computed(() => (active.value ? (props.direction === 'asc' ? 'ascending' : 'descending') : 'none'));
</script>

<template>
    <th scope="col" :aria-sort="ariaSort" :class="['px-4 py-3', align === 'right' ? 'text-right' : 'text-left']">
        <button
            type="button"
            :class="[
                'group inline-flex items-center gap-1 rounded text-xs font-semibold tracking-wide whitespace-nowrap uppercase transition-colors',
                active ? 'text-slate-900' : 'text-slate-500 hover:text-slate-800',
                align === 'right' ? 'flex-row-reverse' : '',
            ]"
            :aria-label="`Sort by ${label}`"
            @click="$emit('sort', column)"
        >
            {{ label }}
            <ArrowUp v-if="active && direction === 'asc'" class="size-3.5" aria-hidden="true" />
            <ArrowDown v-else-if="active" class="size-3.5" aria-hidden="true" />
            <ChevronsUpDown v-else class="size-3.5 opacity-40 group-hover:opacity-80" aria-hidden="true" />
        </button>
    </th>
</template>
