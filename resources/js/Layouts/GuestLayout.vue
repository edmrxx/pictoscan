<script setup>
import { usePage } from '@inertiajs/vue3';

const page = usePage();
</script>

<template>
    <!--
        min-h-dvh: the visible screen height on phones (the browser bar is not counted),
        so the card stays in the center and the page does not scroll for no reason.
    -->
    <div
        class="relative flex min-h-dvh items-center justify-center overflow-hidden bg-page px-4 pt-[max(2rem,env(safe-area-inset-top))] pb-[max(12vh,env(safe-area-inset-bottom))] sm:px-6 sm:py-10"
    >
        <!-- Soft background. The sizes follow the screen width, so phones get a balanced background. -->
        <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
            <div
                class="absolute -top-[20vh] left-1/2 size-[130vw] max-h-[640px] max-w-[640px] -translate-x-1/2 rounded-full bg-link/10 blur-3xl"
            />
            <div
                class="absolute -bottom-[15vh] -left-[25vw] size-[90vw] max-h-[420px] max-w-[420px] rounded-full bg-link/5 blur-3xl sm:bg-primary/10"
            />
            <div
                class="absolute inset-0 bg-[radial-gradient(circle_at_1px_1px,rgb(27_40_69/0.06)_1px,transparent_0)] [background-size:22px_22px]"
            />
        </div>

        <div class="relative w-full max-w-[420px] min-w-0">
            <Transition name="page" mode="out-in" appear>
                <div :key="page.component">
                    <slot />
                </div>
            </Transition>
        </div>
    </div>
</template>
