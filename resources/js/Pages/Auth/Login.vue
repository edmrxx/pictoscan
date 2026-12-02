<script setup>
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { LogIn, ShieldCheck } from 'lucide-vue-next';
import FormField from '@/Components/FormField.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { validationErrors } from '@/lib/alert';

const page = usePage();
const appName = computed(() => page.props.app?.name ?? '');
const initial = computed(() => (appName.value.trim().charAt(0) || '?').toUpperCase());

const form = useForm({
    username: '',
    password: '',
    remember: false,
});

function submit() {
    form.post(route('login.store'), {
        onError: (errors) => validationErrors(errors),
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Sign in" />

    <div class="mb-6 flex flex-col items-center text-center sm:mb-7">
        <span
            class="mb-5 flex size-16 items-center justify-center rounded-2xl bg-primary text-2xl font-bold sm:mb-4 sm:size-12 sm:text-lg text-white shadow-lg shadow-primary/25"
            aria-hidden="true"
        >
            {{ initial }}
        </span>
        <h1 class="text-3xl font-semibold tracking-tight text-slate-900 sm:text-2xl">{{ appName }}</h1>
        <p class="mt-1.5 text-base text-slate-500 sm:mt-1 sm:text-sm">Sign in to continue to your workspace.</p>
    </div>

    <div class="rounded-3xl border border-card-border bg-white/95 p-6 shadow-elevated backdrop-blur sm:rounded-2xl sm:p-8">
        <form class="space-y-6 sm:space-y-5 max-sm:[&_label]:text-base" novalidate @submit.prevent="submit">
            <FormField label="Username" for="username" required :error="form.errors.username">
                <TextInput
                    id="username"
                    v-model="form.username"
                    type="text"
                    autocomplete="username"
                    autocapitalize="none"
                    spellcheck="false"
                    placeholder="Enter your username"
                    class="max-sm:h-13!"
                    autofocus
                    :invalid="!!form.errors.username"
                />
            </FormField>

            <FormField label="Password" for="password" required :error="form.errors.password">
                <TextInput
                    id="password"
                    v-model="form.password"
                    type="password"
                    autocomplete="current-password"
                    placeholder="Enter your password"
                    class="max-sm:h-13!"
                    :invalid="!!form.errors.password"
                />
            </FormField>

            <label class="flex w-fit cursor-pointer items-center gap-2.5 text-sm text-slate-600 select-none">
                <input
                    v-model="form.remember"
                    type="checkbox"
                    class="size-5 rounded border-input-border text-primary accent-primary sm:size-4"
                />
                Remember me
            </label>

            <PrimaryButton block class="max-sm:h-13! max-sm:text-base!" :loading="form.processing" loading-text="Signing in...">
                <span class="inline-flex items-center gap-2">
                    <LogIn class="size-5 sm:size-4" aria-hidden="true" />
                    Sign in
                </span>
            </PrimaryButton>
        </form>
    </div>

    <p class="mt-6 flex items-center justify-center gap-1.5 text-center text-sm text-slate-400 sm:text-xs">
        <ShieldCheck class="size-4 sm:size-3.5" aria-hidden="true" />
        Secure sign-in. Your session is protected.
    </p>
</template>
