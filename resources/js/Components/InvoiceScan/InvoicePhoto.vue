<script setup>
import { computed, ref } from 'vue';
import { ExternalLink, FileText, ImageUp, Maximize2, RotateCcw } from 'lucide-vue-next';
import Modal from '@/Components/Modal.vue';

/**
 * The invoice photo next to the form. Click to see it larger.
 */
const props = defineProps({
    imageUrl: { type: String, required: true },
    mime: { type: String, default: 'image/jpeg' },
    name: { type: String, default: '' },
    canRetake: { type: Boolean, default: false },
    busy: { type: Boolean, default: false },
});

const emit = defineEmits(['retake']);

const open = ref(false);
const isPdf = computed(() => props.mime === 'application/pdf');
</script>

<template>
    <section class="rounded-card border border-card-border bg-white shadow-card" aria-labelledby="photo-title">
        <header class="flex items-center justify-between gap-2 border-b border-card-border px-4 py-3">
            <h2 id="photo-title" class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                <ImageUp class="size-4 text-slate-400" aria-hidden="true" />
                Invoice photo
            </h2>
            <button
                v-if="canRetake"
                type="button"
                :disabled="busy"
                class="inline-flex min-h-11 items-center gap-1.5 rounded-md px-2.5 text-sm font-medium text-slate-600 hover:bg-slate-100 disabled:opacity-50 sm:min-h-9"
                @click="emit('retake')"
            >
                <RotateCcw class="size-4" aria-hidden="true" />
                Retake
            </button>
        </header>

        <div class="p-3">
            <a
                v-if="isPdf"
                :href="imageUrl"
                target="_blank"
                rel="noopener"
                class="flex flex-col items-center gap-2 rounded-lg border border-dashed border-input-border bg-page px-4 py-10 text-center text-sm font-medium text-link hover:underline"
            >
                <FileText class="size-10 text-slate-400" aria-hidden="true" />
                Open the PDF
                <span class="inline-flex items-center gap-1 text-xs font-normal text-slate-500">
                    Opens in a new tab <ExternalLink class="size-3" aria-hidden="true" />
                </span>
            </a>
            <button
                v-else
                type="button"
                class="group relative block w-full overflow-hidden rounded-lg border border-card-border bg-page"
                aria-label="Open the invoice photo larger"
                @click="open = true"
            >
                <img :src="imageUrl" alt="Invoice photo" class="max-h-[60vh] w-full object-contain lg:max-h-[calc(100vh-14rem)]" />
                <span
                    class="absolute right-2 bottom-2 inline-flex items-center gap-1 rounded-md bg-slate-900/70 px-2 py-1 text-xs font-medium text-white opacity-90 group-hover:opacity-100"
                    aria-hidden="true"
                >
                    <Maximize2 class="size-3.5" />
                    Larger
                </span>
            </button>
            <p v-if="name" class="mt-2 truncate px-1 text-xs text-slate-400" :title="name">{{ name }}</p>
        </div>

        <Modal :show="open" title="Invoice photo" max-width="max-w-5xl" @close="open = false">
            <div class="max-h-[80vh] overflow-auto bg-page p-3">
                <img :src="imageUrl" alt="Invoice photo, large" class="mx-auto h-auto max-w-full" />
            </div>
            <footer class="flex justify-end border-t border-card-border px-5 py-3">
                <a :href="imageUrl" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-sm font-medium text-link hover:underline">
                    Open in a new tab
                    <ExternalLink class="size-3.5" aria-hidden="true" />
                </a>
            </footer>
        </Modal>
    </section>
</template>
