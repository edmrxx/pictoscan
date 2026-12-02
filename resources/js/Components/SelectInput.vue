<script setup>
import { ChevronDown } from 'lucide-vue-next';

defineOptions({ inheritAttrs: false });

/**
 * options: [{ value, label }]. The value type is kept (numbers stay numbers).
 */
const model = defineModel({ type: [String, Number, null], default: null });

defineProps({
    id: { type: String, default: undefined },
    options: { type: Array, required: true },
    placeholder: { type: String, default: '' },
    invalid: { type: Boolean, default: false },
    // Light orange border: the value needs the user's check.
    warn: { type: Boolean, default: false },
});
</script>

<template>
    <div class="relative">
        <select
            :id="id"
            v-model="model"
            :aria-invalid="invalid ? 'true' : undefined"
            :aria-describedby="invalid && id ? `${id}-error` : undefined"
            :class="[
                'h-input w-full appearance-none rounded-input border bg-white pr-10 pl-3 text-base sm:text-sm text-slate-900 shadow-xs transition',
                'focus:ring-4 focus:outline-none',
                invalid
                    ? 'border-danger focus:border-danger focus:ring-danger/15'
                    : warn
                      ? 'border-orange-300 bg-orange-50/40 focus:border-orange-400 focus:ring-orange-200/60'
                      : 'border-input-border focus:border-link focus:ring-link/15',
                model === null || model === '' ? 'text-slate-400' : '',
            ]"
            v-bind="$attrs"
        >
            <option v-if="placeholder" :value="null" disabled>{{ placeholder }}</option>
            <option v-for="option in options" :key="option.value" :value="option.value" class="text-slate-900">
                {{ option.label }}
            </option>
        </select>
        <ChevronDown
            class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-slate-400"
            aria-hidden="true"
        />
    </div>
</template>
