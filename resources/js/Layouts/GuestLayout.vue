<script setup>
import { usePage } from '@inertiajs/vue3';

const page = usePage();
</script>

<template>
    <div class="relative flex min-h-screen items-center justify-center overflow-hidden bg-page px-4 py-10">
        <!-- Soft background -->
        <div class="pointer-events-none absolute inset-0" aria-hidden="true">
            <div class="absolute -top-40 left-1/2 size-[640px] -translate-x-1/2 rounded-full bg-link/10 blur-3xl" />
            <div class="absolute -bottom-48 -left-32 size-[420px] rounded-full bg-primary/10 blur-3xl" />
            <div
                class="absolute inset-0 bg-[radial-gradient(circle_at_1px_1px,rgb(27_40_69/0.06)_1px,transparent_0)] [background-size:22px_22px]"
            />
        </div>

        <div class="relative w-full max-w-[420px]">
            <Transition name="page" mode="out-in" appear>
                <div :key="page.component">
                    <slot />
                </div>
            </Transition>
        </div>
    </div>
</template>
