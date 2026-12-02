<script setup>
import { computed, ref } from 'vue';
import { Eye, EyeOff } from 'lucide-vue-next';

defineOptions({ inheritAttrs: false });

const model = defineModel({ type: [String, Number], default: '' });

const props = defineProps({
    id: { type: String, default: undefined },
    type: { type: String, default: 'text' },
    invalid: { type: Boolean, default: false },
    // Light orange border: the value needs the user's check.
    warn: { type: Boolean, default: false },
    readonly: { type: Boolean, default: false },
});

const input = ref(null);
const visible = ref(false);

const isPassword = computed(() => props.type === 'password');
const inputType = computed(() => (isPassword.value && visible.value ? 'text' : props.type));

defineExpose({ focus: () => input.value?.focus() });
</script>

<template>
    <div class="relative">
        <input
            :id="id"
            ref="input"
            v-model="model"
            :type="inputType"
            :readonly="readonly"
            :aria-invalid="invalid ? 'true' : undefined"
            :aria-describedby="invalid && id ? `${id}-error` : undefined"
            :class="[
                'h-input w-full rounded-input border bg-white px-3 text-base sm:text-sm text-slate-900 shadow-xs transition',
                'placeholder:text-slate-400 focus:outline-none focus:ring-4',
                invalid
                    ? 'border-danger focus:border-danger focus:ring-danger/15'
                    : warn
                      ? 'border-orange-300 bg-orange-50/40 focus:border-orange-400 focus:ring-orange-200/60'
                      : 'border-input-border focus:border-link focus:ring-link/15',
                readonly ? 'cursor-default bg-readonly text-slate-600' : '',
                isPassword ? 'pr-11' : '',
            ]"
            v-bind="$attrs"
        />
        <button
            v-if="isPassword"
            type="button"
            class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-input text-slate-400 transition hover:text-slate-700"
            :aria-label="visible ? 'Hide password' : 'Show password'"
            :aria-pressed="visible"
            @click="visible = !visible"
        >
            <EyeOff v-if="visible" class="size-[18px]" aria-hidden="true" />
            <Eye v-else class="size-[18px]" aria-hidden="true" />
        </button>
    </div>
</template>
