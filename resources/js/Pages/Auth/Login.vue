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

    <div class="mb-7 flex flex-col items-center text-center">
        <span
            class="mb-4 flex size-12 items-center justify-center rounded-2xl bg-primary text-lg font-bold text-white shadow-lg shadow-primary/25"
            aria-hidden="true"
        >
            {{ initial }}
        </span>
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ appName }}</h1>
        <p class="mt-1 text-sm text-slate-500">Sign in to continue to your workspace.</p>
    </div>

    <div class="rounded-2xl border border-card-border bg-white/95 p-6 shadow-elevated backdrop-blur sm:p-8">
        <form class="space-y-5" novalidate @submit.prevent="submit">
            <FormField label="Username" for="username" required :error="form.errors.username">
                <TextInput
                    id="username"
                    v-model="form.username"
                    type="text"
                    autocomplete="username"
                    autocapitalize="none"
                    spellcheck="false"
                    placeholder="Enter your username"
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
                    :invalid="!!form.errors.password"
                />
            </FormField>

            <label class="flex w-fit cursor-pointer items-center gap-2.5 text-sm text-slate-600 select-none">
                <input
                    v-model="form.remember"
                    type="checkbox"
                    class="size-4 rounded border-input-border text-primary accent-primary"
                />
                Remember me
            </label>

            <PrimaryButton block :loading="form.processing" loading-text="Signing in...">
                <span class="inline-flex items-center gap-2">
                    <LogIn class="size-4" aria-hidden="true" />
                    Sign in
                </span>
            </PrimaryButton>
        </form>
    </div>

    <p class="mt-6 flex items-center justify-center gap-1.5 text-xs text-slate-400">
        <ShieldCheck class="size-3.5" aria-hidden="true" />
        Secure sign-in. Your session is protected.
    </p>
</template>
