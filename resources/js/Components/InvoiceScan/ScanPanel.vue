<script setup>
import { ref } from 'vue';
import { Camera, CircleAlert, Keyboard, ScanLine, Upload } from 'lucide-vue-next';

/**
 * "Scan an invoice" panel: drop area, Take photo, Upload file.
 * Emits "file" with the chosen File, or "manual".
 */
defineProps({
    maxMb: { type: Number, default: 10 },
    error: { type: String, default: '' },
});

const emit = defineEmits(['file', 'manual']);

const cameraInput = ref(null);
const fileInput = ref(null);
const dragging = ref(false);

function pick(event) {
    const file = event.target.files?.[0];
    event.target.value = '';

    if (file) {
        emit('file', file);
    }
}

function drop(event) {
    dragging.value = false;
    const file = event.dataTransfer?.files?.[0];

    if (file) {
        emit('file', file);
    }
}
</script>

<template>
    <section class="rounded-card border border-card-border bg-white p-5 shadow-card sm:p-6" aria-labelledby="scan-title">
        <div
            :class="[
                'flex flex-col items-center rounded-xl border-2 border-dashed px-5 py-9 text-center transition-colors sm:px-8',
                dragging ? 'border-link bg-info-bg/60' : 'border-input-border bg-page',
            ]"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="drop"
        >
            <span class="mb-4 flex size-14 items-center justify-center rounded-2xl bg-primary text-white shadow-lg shadow-primary/20" aria-hidden="true">
                <ScanLine class="size-7" />
            </span>
            <h2 id="scan-title" class="text-lg font-semibold text-slate-900">Scan an invoice</h2>
            <p class="mt-1 max-w-md text-sm text-slate-500">
                Take a photo of the sales invoice or upload a file. The AI reads it and fills in the form for you. You check
                the values before you save.
            </p>

            <div class="mt-6 flex w-full flex-col justify-center gap-2.5 sm:w-auto sm:flex-row">
                <button
                    type="button"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-input bg-primary px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-hover active:scale-[0.99]"
                    @click="cameraInput?.click()"
                >
                    <Camera class="size-[18px]" aria-hidden="true" />
                    Take photo
                </button>
                <button
                    type="button"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-input border border-input-border bg-white px-5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 active:scale-[0.99]"
                    @click="fileInput?.click()"
                >
                    <Upload class="size-[18px]" aria-hidden="true" />
                    Upload file
                </button>
            </div>

            <input ref="cameraInput" type="file" accept="image/*" capture="environment" class="sr-only" tabindex="-1" aria-hidden="true" @change="pick" />
            <input
                ref="fileInput"
                type="file"
                accept="image/jpeg,image/png,image/webp,application/pdf"
                class="sr-only"
                tabindex="-1"
                aria-hidden="true"
                @change="pick"
            />

            <p class="mt-4 text-xs text-slate-500">
                JPG, PNG or PDF, up to {{ maxMb }} MB. The photo is sent to an AI service to read it.
            </p>
            <p class="mt-1 hidden text-xs text-slate-400 sm:block">You can also drop a file here.</p>
        </div>

        <div
            v-if="error"
            class="mt-4 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
            role="alert"
        >
            <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
            <p>{{ error }}</p>
        </div>

        <div class="mt-4 flex justify-center">
            <button
                type="button"
                class="inline-flex min-h-11 items-center gap-2 rounded-input px-3 text-sm font-medium text-link hover:underline"
                @click="emit('manual')"
            >
                <Keyboard class="size-4" aria-hidden="true" />
                Enter manually instead
            </button>
        </div>
    </section>
</template>
