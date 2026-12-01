<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { Menu, PanelLeftClose, PanelLeftOpen } from 'lucide-vue-next';
import Sidebar from '@/Components/Sidebar.vue';

const STORAGE_KEY = 'sidebar-collapsed';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const userInitial = computed(() => (user.value?.name?.trim().charAt(0) || '?').toUpperCase());

const collapsed = ref(false);
const mobileOpen = ref(false);

function readCollapsed() {
    try {
        return window.localStorage.getItem(STORAGE_KEY) === '1';
    } catch {
        return false;
    }
}

function toggleCollapsed() {
    collapsed.value = !collapsed.value;

    try {
        window.localStorage.setItem(STORAGE_KEY, collapsed.value ? '1' : '0');
    } catch {
        // Storage is not available (private mode). Keep the state in memory only.
    }
}

function onKeydown(event) {
    if (event.key === 'Escape') {
        mobileOpen.value = false;
    }
}

let removeNavigateListener = null;

onMounted(() => {
    collapsed.value = readCollapsed();
    window.addEventListener('keydown', onKeydown);
    // Close the mobile drawer after each page change.
    removeNavigateListener = router.on('navigate', () => {
        mobileOpen.value = false;
    });
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    removeNavigateListener?.();
});
</script>

<template>
    <div class="min-h-screen bg-page">
        <Sidebar :collapsed="collapsed" :mobile-open="mobileOpen" @close="mobileOpen = false" />

        <!-- Mobile overlay -->
        <Transition name="fade">
            <div
                v-if="mobileOpen"
                class="fixed inset-0 z-30 bg-slate-950/60 backdrop-blur-[2px] lg:hidden"
                aria-hidden="true"
                @click="mobileOpen = false"
            />
        </Transition>

        <div :class="['flex min-h-screen flex-col transition-[padding] duration-300 ease-out', collapsed ? 'lg:pl-[76px]' : 'lg:pl-64']">
            <!-- Top area -->
            <header
                class="sticky top-0 z-20 flex h-16 shrink-0 items-center gap-3 border-b border-card-border bg-white/85 px-4 backdrop-blur-md sm:px-6 lg:px-8"
            >
                <button
                    type="button"
                    class="flex size-10 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 lg:hidden"
                    aria-label="Open menu"
                    :aria-expanded="mobileOpen"
                    @click="mobileOpen = true"
                >
                    <Menu class="size-5" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    class="hidden size-10 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900 lg:flex"
                    :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                    :title="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                    @click="toggleCollapsed"
                >
                    <PanelLeftOpen v-if="collapsed" class="size-5" aria-hidden="true" />
                    <PanelLeftClose v-else class="size-5" aria-hidden="true" />
                </button>

                <div v-if="user" class="ml-auto flex items-center gap-3">
                    <div class="hidden text-right sm:block">
                        <p class="text-sm leading-tight font-semibold text-slate-900">{{ user.name }}</p>
                        <p class="text-xs leading-tight text-slate-500">@{{ user.username }}</p>
                    </div>
                    <span
                        class="flex size-9 items-center justify-center rounded-full bg-primary text-sm font-semibold text-white ring-4 ring-slate-100"
                        aria-hidden="true"
                    >
                        {{ userInitial }}
                    </span>
                </div>
            </header>

            <!-- Content -->
            <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <Transition name="page" mode="out-in" appear>
                    <div :key="page.component">
                        <slot />
                    </div>
                </Transition>
            </main>
        </div>
    </div>
</template>
