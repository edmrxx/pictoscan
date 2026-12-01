<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import { X } from 'lucide-vue-next';

/**
 * Accessible dialog. It is teleported to <body>, so a <form> inside it is
 * never nested in a form of the page.
 */
const props = defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, required: true },
    maxWidth: { type: String, default: 'max-w-lg' },
});

const emit = defineEmits(['close']);

const panel = ref(null);
const titleId = `modal-title-${Math.random().toString(36).slice(2, 9)}`;
let lastFocused = null;

function onKeydown(event) {
    if (event.key === 'Escape') {
        emit('close');
    }
}

watch(
    () => props.show,
    async (open) => {
        if (open) {
            lastFocused = document.activeElement;
            document.body.style.overflow = 'hidden';
            window.addEventListener('keydown', onKeydown);
            await nextTick();
            (panel.value?.querySelector('input, select, textarea') ?? panel.value?.querySelector('button'))?.focus();
        } else {
            document.body.style.overflow = '';
            window.removeEventListener('keydown', onKeydown);
            lastFocused?.focus?.();
        }
    },
);

onBeforeUnmount(() => {
    document.body.style.overflow = '';
    window.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <Teleport to="body">
        <Transition name="fade">
            <div v-if="show" class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center">
                <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-[2px]" aria-hidden="true" @click="emit('close')" />
                <div
                    ref="panel"
                    role="dialog"
                    aria-modal="true"
                    :aria-labelledby="titleId"
                    :class="['relative w-full rounded-card border border-card-border bg-white shadow-elevated', maxWidth]"
                >
                    <header class="flex items-center justify-between gap-3 border-b border-card-border px-5 py-4 sm:px-6">
                        <h2 :id="titleId" class="text-base font-semibold text-slate-900">{{ title }}</h2>
                        <button
                            type="button"
                            class="flex size-8 items-center justify-center rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                            aria-label="Close"
                            @click="emit('close')"
                        >
                            <X class="size-4" aria-hidden="true" />
                        </button>
                    </header>
                    <slot />
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
