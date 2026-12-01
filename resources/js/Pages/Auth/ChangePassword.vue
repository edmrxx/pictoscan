<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, CircleCheck, Circle, KeyRound, TriangleAlert } from 'lucide-vue-next';
import Breadcrumbs from '@/Components/Breadcrumbs.vue';
import PageCard from '@/Components/PageCard.vue';
import FormField from '@/Components/FormField.vue';
import TextInput from '@/Components/TextInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { validationErrors } from '@/lib/alert';

const props = defineProps({
    forced: { type: Boolean, default: false },
});

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const rules = computed(() => [
    { label: 'At least 8 characters', ok: form.password.length >= 8 },
    { label: 'At least one letter', ok: /\p{L}/u.test(form.password) },
    { label: 'At least one number', ok: /\d/.test(form.password) },
    {
        label: 'Different from the current password',
        ok: form.password.length > 0 && form.password !== form.current_password,
    },
    {
        label: 'Both new passwords match',
        ok: form.password.length > 0 && form.password === form.password_confirmation,
    },
]);

function submit() {
    form.put(route('password.update'), {
        preserveScroll: true,
        onError: (errors) => validationErrors(errors),
        onSuccess: () => form.reset(),
    });
}
</script>

<template>
    <Head title="Change Password" />

    <Breadcrumbs :items="[{ label: 'Home', href: route('home') }, { label: 'Settings' }, { label: 'Change Password' }]" />

    <div class="max-w-2xl">
        <PageCard title="Change Password" subtitle="Keep your account safe with a strong password." :icon="KeyRound">
            <template v-if="!props.forced" #actions>
                <Link
                    :href="route('dashboard')"
                    class="inline-flex h-9 items-center gap-1.5 rounded-input border border-input-border bg-white px-3 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                >
                    <ArrowLeft class="size-4" aria-hidden="true" />
                    Back
                </Link>
            </template>

            <div
                v-if="props.forced"
                class="mb-6 flex gap-3 rounded-lg border border-warning/15 bg-warning-bg px-4 py-3 text-sm text-warning"
                role="status"
            >
                <TriangleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                <p>For your security, change the temporary password before you continue.</p>
            </div>

            <form class="space-y-5" novalidate @submit.prevent="submit">
                <FormField label="Current Password" for="current_password" required :error="form.errors.current_password">
                    <TextInput
                        id="current_password"
                        v-model="form.current_password"
                        type="password"
                        autocomplete="current-password"
                        :invalid="!!form.errors.current_password"
                    />
                </FormField>

                <FormField
                    label="New Password"
                    for="password"
                    required
                    hint="Use at least 8 characters with letters and numbers."
                    :error="form.errors.password"
                >
                    <TextInput
                        id="password"
                        v-model="form.password"
                        type="password"
                        autocomplete="new-password"
                        :invalid="!!form.errors.password"
                    />
                </FormField>

                <FormField
                    label="Confirm New Password"
                    for="password_confirmation"
                    required
                    :error="form.errors.password_confirmation"
                >
                    <TextInput
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        type="password"
                        autocomplete="new-password"
                        :invalid="!!form.errors.password_confirmation"
                    />
                </FormField>

                <ul class="grid gap-2 rounded-lg border border-card-border bg-page px-4 py-3 text-sm sm:grid-cols-2" aria-label="Password rules">
                    <li
                        v-for="rule in rules"
                        :key="rule.label"
                        :class="['flex items-center gap-2 transition-colors', rule.ok ? 'text-success' : 'text-slate-500']"
                    >
                        <CircleCheck v-if="rule.ok" class="size-4 shrink-0" aria-hidden="true" />
                        <Circle v-else class="size-4 shrink-0" aria-hidden="true" />
                        <span>{{ rule.label }}</span>
                    </li>
                </ul>

                <div class="flex justify-end border-t border-card-border pt-5">
                    <PrimaryButton :loading="form.processing" loading-text="Saving...">Change Password</PrimaryButton>
                </div>
            </form>
        </PageCard>
    </div>
</template>
