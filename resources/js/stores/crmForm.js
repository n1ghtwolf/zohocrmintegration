import { defineStore } from 'pinia';
import { reactive, ref } from 'vue';

export const useCrmFormStore = defineStore('crmForm', () => {
    const form = reactive({
        deal_name: '',
        deal_stage: '',
        account_name: '',
        account_website: '',
        account_phone: '',
    });

    const loading = ref(false);
    const success = ref(false);
    const successMessage = ref('');
    const errors = reactive({});
    const apiError = ref('');
    const dealStages = ref({});

    function resetMessages() {
        success.value = false;
        successMessage.value = '';
        apiError.value = '';
        Object.keys(errors).forEach(key => delete errors[key]);
    }

    function resetForm() {
        form.deal_name = '';
        form.deal_stage = '';
        form.account_name = '';
        form.account_website = '';
        form.account_phone = '';
        resetMessages();
    }

    return {
        form,
        loading,
        success,
        successMessage,
        errors,
        apiError,
        dealStages,
        resetMessages,
        resetForm,
    };
});
