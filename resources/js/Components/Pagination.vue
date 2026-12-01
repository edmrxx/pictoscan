<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';

/**
 * Laravel LengthAwarePaginator (as JSON). Uses the page numbers only.
 * Labels from Laravel are not rendered as HTML.
 */
const props = defineProps({
    paginator: { type: Object, required: true },
});

const pages = computed(() => props.paginator.links.slice(1, -1));
const prev = computed(() => props.paginator.prev_page_url);
const next = computed(() => props.paginator.next_page_url);
</script>

<template>
    <div
        v-if="paginator.total > 0"
        class="flex flex-col items-center justify-between gap-3 border-t border-card-border px-5 py-3.5 text-sm sm:flex-row sm:px-6"
    >
        <p class="text-slate-500">
            Showing <span class="font-semibold text-slate-700">{{ paginator.from }}</span>
            to <span class="font-semibold text-slate-700">{{ paginator.to }}</span>
            of <span class="font-semibold text-slate-700">{{ paginator.total }}</span> results
        </p>

        <nav v-if="paginator.last_page > 1" class="flex items-center gap-1" aria-label="Pagination">
            <component
                :is="prev ? Link : 'span'"
                :href="prev ?? undefined"
                preserve-scroll
                preserve-state
                :class="[
                    'inline-flex size-9 items-center justify-center rounded-md border border-input-border bg-white',
                    prev ? 'text-slate-600 hover:bg-slate-50' : 'cursor-not-allowed text-slate-300',
                ]"
                aria-label="Previous page"
            >
                <ChevronLeft class="size-4" aria-hidden="true" />
            </component>

            <template v-for="(link, index) in pages" :key="index">
                <span v-if="!link.url" class="inline-flex size-9 items-center justify-center text-slate-400">…</span>
                <Link
                    v-else
                    :href="link.url"
                    preserve-scroll
                    preserve-state
                    :aria-current="link.active ? 'page' : undefined"
                    :aria-label="`Page ${link.label}`"
                    :class="[
                        'inline-flex h-9 min-w-9 items-center justify-center rounded-md px-2 font-medium transition',
                        link.active
                            ? 'bg-primary text-white shadow-sm'
                            : 'border border-input-border bg-white text-slate-600 hover:bg-slate-50',
                    ]"
                >
                    {{ link.label }}
                </Link>
            </template>

            <component
                :is="next ? Link : 'span'"
                :href="next ?? undefined"
                preserve-scroll
                preserve-state
                :class="[
                    'inline-flex size-9 items-center justify-center rounded-md border border-input-border bg-white',
                    next ? 'text-slate-600 hover:bg-slate-50' : 'cursor-not-allowed text-slate-300',
                ]"
                aria-label="Next page"
            >
                <ChevronRight class="size-4" aria-hidden="true" />
            </component>
        </nav>
    </div>
</template>
