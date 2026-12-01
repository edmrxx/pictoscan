<script setup>
defineProps({
    label: { type: String, required: true },
    for: { type: String, default: undefined },
    required: { type: Boolean, default: false },
    hint: { type: String, default: '' },
    error: { type: String, default: '' },
    // A note that needs the user's check (dark orange). Shown when there is no error.
    warning: { type: String, default: '' },
});
</script>

<template>
    <div class="space-y-1.5">
        <div class="flex items-center justify-between gap-2">
            <label :for="$props.for" class="text-sm font-medium text-slate-700">
                {{ label }}
                <span v-if="required" class="text-required" aria-hidden="true">*</span>
                <span v-if="required" class="sr-only">(required)</span>
            </label>
            <slot name="badge" />
        </div>
        <slot />
        <p v-if="error" :id="$props.for ? `${$props.for}-error` : undefined" class="text-sm text-danger" role="alert">
            {{ error }}
        </p>
        <p
            v-else-if="warning"
            :id="$props.for ? `${$props.for}-warning` : undefined"
            class="flex items-start gap-1 text-xs font-medium text-warning"
        >
            {{ warning }}
        </p>
        <p v-else-if="hint" :id="$props.for ? `${$props.for}-hint` : undefined" class="text-xs text-slate-500">
            {{ hint }}
        </p>
    </div>
</template>
