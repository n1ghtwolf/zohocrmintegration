<template>
    <div class="w-full max-w-lg mx-auto p-6">
        <div class="bg-white rounded-2xl shadow-lg p-8">
            <h1 class="text-2xl font-bold text-gray-900 mb-6 text-center">
                Create Deal with Account
            </h1>

            <div class="space-y-4 mb-6">
                <FormAlert v-if="store.success" :message="store.successMessage" type="success" />
                <FormAlert v-if="store.apiError" :message="store.apiError" type="error" />
            </div>

            <form @submit.prevent="submitForm" class="space-y-8">
                <AccountFields />

                <hr class="border-gray-200" />

                <DealFields />

                <BaseButton type="submit" :loading="store.loading" class="w-full">
                    Create Deal
                </BaseButton>
            </form>
        </div>
    </div>
</template>

<script setup>
import { onMounted } from 'vue';
import { useCrmFormStore } from '../stores/crmForm';
import { useCrmApi } from '../composables/useCrmApi';
import AccountFields from './form/AccountFields.vue';
import DealFields from './form/DealFields.vue';
import FormAlert from './form/FormAlert.vue';
import BaseButton from './ui/BaseButton.vue';

const store = useCrmFormStore();
const { fetchDealStages, submitForm } = useCrmApi();

onMounted(() => {
    fetchDealStages();
});
</script>
