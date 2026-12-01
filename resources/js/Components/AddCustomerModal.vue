<script setup>
import { watch } from 'vue';
import { router, useHttp } from '@inertiajs/vue3';
import { UserPlus } from 'lucide-vue-next';
import Modal from './Modal.vue';
import FormField from './FormField.vue';
import TextInput from './TextInput.vue';
import PrimaryButton from './PrimaryButton.vue';
import SecondaryButton from './SecondaryButton.vue';
import { error, sessionExpired, toast, validationErrors } from '@/lib/alert';

const props = defineProps({
    show: { type: Boolean, default: false },
    // Optional values to type in first, for example { name, tin } from a scanned invoice.
    initial: { type: Object, default: null },
});

const emit = defineEmits(['close', 'created']);

const http = useHttp({
    name: '',
    tin: '',
    address: '',
});

watch(
    () => props.show,
    (open) => {
        if (open && props.initial) {
            http.name = props.initial.name ?? '';
            http.tin = props.initial.tin ?? '';
            http.address = props.initial.address ?? '';
        }
    },
);

function close() {
    http.resetAndClearErrors();
    emit('close');
}

async function submit() {
    try {
        await http.post(route('customers.store'), {
            onSuccess: (response) => {
                emit('created', response.customer);
                toast('success', 'Customer added', response.customer.name);
                http.resetAndClearErrors();
            },
            onError: (errors) => validationErrors(errors),
        });
    } catch (e) {
        const status = e?.response?.status;

        if (status === 401 || status === 419) {
            await sessionExpired();
            router.visit(route('login'));
            return;
        }

        error('Could not save the customer', 'Please try again.');
    }
}
</script>

<template>
    <Modal :show="show" title="Add Customer" @close="close">
        <form novalidate @submit.prevent="submit">
            <div class="space-y-5 px-5 py-5 sm:px-6">
                <FormField label="Name" for="new_customer_name" required :error="http.errors.name">
                    <TextInput
                        id="new_customer_name"
                        v-model="http.name"
                        maxlength="150"
                        autocomplete="off"
                        placeholder="Customer or company name"
                        :invalid="!!http.errors.name"
                    />
                </FormField>
                <FormField label="TIN" for="new_customer_tin" :error="http.errors.tin">
                    <TextInput
                        id="new_customer_tin"
                        v-model="http.tin"
                        maxlength="20"
                        autocomplete="off"
                        placeholder="000-000-000-00000"
                        :invalid="!!http.errors.tin"
                    />
                </FormField>
                <FormField label="Address" for="new_customer_address" :error="http.errors.address">
                    <TextInput
                        id="new_customer_address"
                        v-model="http.address"
                        maxlength="255"
                        autocomplete="off"
                        :invalid="!!http.errors.address"
                    />
                </FormField>
            </div>
            <footer class="flex justify-end gap-2 rounded-b-card border-t border-card-border bg-page px-5 py-4 sm:px-6">
                <SecondaryButton @click="close">Cancel</SecondaryButton>
                <PrimaryButton :loading="http.processing" loading-text="Saving...">
                    <span class="inline-flex items-center gap-2">
                        <UserPlus class="size-4" aria-hidden="true" />
                        Save Customer
                    </span>
                </PrimaryButton>
            </footer>
        </form>
    </Modal>
</template>
