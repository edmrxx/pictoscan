<script setup>
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import SidebarItem from './SidebarItem.vue';
import { menu } from '@/config/menu';
import { can } from '@/lib/can';
import { confirm } from '@/lib/alert';

const props = defineProps({
    collapsed: { type: Boolean, default: false },
    mobileOpen: { type: Boolean, default: false },
});

const emit = defineEmits(['close']);

const page = usePage();
const appName = computed(() => page.props.app?.name ?? '');
const initial = computed(() => (appName.value.trim().charAt(0) || '?').toUpperCase());

// Only sections with at least one allowed item.
const sections = computed(() =>
    menu
        .map((section) => ({ ...section, items: section.items.filter((item) => can(item.permission)) }))
        .filter((section) => section.items.length > 0),
);

async function handleAction(item) {
    if (item.action === 'logout') {
        const ok = await confirm({
            title: 'Log out?',
            text: 'You will need to sign in again to continue.',
            confirmText: 'Log out',
            danger: true,
        });

        if (ok) {
            router.post(route(item.route));
        }
    }
}
</script>

<template>
    <aside
        :class="[
            'fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-sidebar text-sidebar-text shadow-xl transition-[width,transform] duration-300 ease-out lg:shadow-none',
            props.mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
            props.collapsed ? 'lg:w-[76px]' : 'lg:w-64',
        ]"
        aria-label="Main navigation"
    >
        <!-- Logo block -->
        <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/5 px-4" :class="collapsed ? 'lg:justify-center lg:px-0' : ''">
            <span
                class="flex size-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#3B5BDB] to-link text-sm font-bold text-white shadow-lg shadow-black/20 ring-2 ring-white/10"
                aria-hidden="true"
            >
                {{ initial }}
            </span>
            <span :class="['truncate text-[15px] font-semibold tracking-tight text-white', collapsed ? 'lg:hidden' : '']">
                {{ appName }}
            </span>
            <button
                type="button"
                class="ml-auto flex size-9 items-center justify-center rounded-lg text-sidebar-label hover:bg-sidebar-hover hover:text-white lg:hidden"
                aria-label="Close menu"
                @click="emit('close')"
            >
                <X class="size-5" aria-hidden="true" />
            </button>
        </div>

        <!-- Menu -->
        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
            <div v-for="section in sections" :key="section.section">
                <p
                    :class="[
                        'mb-2 px-3 text-[11px] font-semibold tracking-[0.08em] text-sidebar-label uppercase',
                        collapsed ? 'lg:sr-only' : '',
                    ]"
                >
                    {{ section.section }}
                </p>
                <div v-if="collapsed" class="mx-auto mb-2 hidden h-px w-8 bg-white/10 lg:block" aria-hidden="true" />
                <ul class="space-y-1">
                    <li v-for="item in section.items" :key="item.route">
                        <SidebarItem :item="item" :collapsed="collapsed" @action="handleAction" />
                    </li>
                </ul>
            </div>
        </nav>

        <div :class="['border-t border-white/5 px-5 py-4 text-[11px] text-sidebar-label', collapsed ? 'lg:hidden' : '']">
            &copy; {{ new Date().getFullYear() }} {{ appName }}
        </div>
    </aside>
</template>
