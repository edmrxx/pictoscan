<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { CircleCheck, FileText, LoaderCircle, Circle } from 'lucide-vue-next';

/**
 * "Reading your invoice" panel. The steps are only a visual guide: the
 * server does the work in one request.
 */
const props = defineProps({
    previewUrl: { type: String, default: null },
    fileName: { type: String, default: '' },
});

const emit = defineEmits(['cancel']);

const elapsed = ref(0);
let timer = null;

onMounted(() => {
    const start = Date.now();
    timer = setInterval(() => {
        elapsed.value = (Date.now() - start) / 1000;
    }, 200);
});

onBeforeUnmount(() => clearInterval(timer));

// Moves fast first, then slower, and stops at 92% until the answer comes.
const progress = computed(() => Math.min(92, Math.round(92 * (1 - Math.exp(-elapsed.value / 7)))));

const steps = ['Image received', 'Reading the text', 'Filling in the form'];
const current = computed(() => (elapsed.value < 1.2 ? 0 : elapsed.value < 7 ? 1 : 2));
const statusText = computed(() => `Reading your invoice. Step ${current.value + 1} of 3: ${steps[current.value]}.`);

const isPdf = computed(() => !props.previewUrl);
</script>

<template>
    <section class="rounded-card border border-card-border bg-white p-5 shadow-card sm:p-6" aria-labelledby="progress-title">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
            <div
                class="relative mx-auto flex h-36 w-28 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-card-border bg-page sm:mx-0"
                aria-hidden="true"
            >
                <img v-if="!isPdf" :src="previewUrl" alt="" class="h-full w-full object-cover opacity-80" />
                <FileText v-else class="size-10 text-slate-400" />
                <span class="scan-beam absolute inset-x-0 h-8 bg-gradient-to-b from-transparent via-link/30 to-transparent" />
            </div>

            <div class="min-w-0 flex-1">
                <h2 id="progress-title" class="text-lg font-semibold text-slate-900">Reading your invoice</h2>
                <p class="mt-0.5 truncate text-sm text-slate-500" :title="fileName">{{ fileName }}</p>

                <div
                    class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100"
                    role="progressbar"
                    aria-label="Scan progress"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    :aria-valuenow="progress"
                >
                    <div class="h-full rounded-full bg-gradient-to-r from-primary to-link transition-[width] duration-300" :style="{ width: `${progress}%` }" />
                </div>

                <ol class="mt-4 space-y-2 text-sm">
                    <li v-for="(step, index) in steps" :key="step" class="flex items-center gap-2">
                        <CircleCheck v-if="index < current" class="size-4 text-success" aria-hidden="true" />
                        <LoaderCircle v-else-if="index === current" class="size-4 animate-spin text-link" aria-hidden="true" />
                        <Circle v-else class="size-4 text-slate-300" aria-hidden="true" />
                        <span :class="index <= current ? 'font-medium text-slate-800' : 'text-slate-400'">{{ step }}</span>
                    </li>
                </ol>

                <p class="sr-only" aria-live="polite">{{ statusText }}</p>
                <p class="mt-3 text-xs text-slate-400">This usually takes 5 to 20 seconds.</p>
            </div>
        </div>

        <div class="mt-5 flex justify-end border-t border-card-border pt-4">
            <button
                type="button"
                class="inline-flex min-h-11 items-center rounded-input border border-input-border bg-white px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50 sm:min-h-0 sm:h-input"
                @click="emit('cancel')"
            >
                Cancel
            </button>
        </div>
    </section>
</template>

<style scoped>
.scan-beam {
    animation: scan-beam 1.8s ease-in-out infinite;
}

@keyframes scan-beam {
    0% {
        top: -2rem;
    }
    100% {
        top: 100%;
    }
}

@media (prefers-reduced-motion: reduce) {
    .scan-beam {
        animation: none;
        display: none;
    }
}
</style>
