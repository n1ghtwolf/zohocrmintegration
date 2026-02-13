import { useCrmFormStore } from '../stores/crmForm';

export function useCrmApi() {
    const store = useCrmFormStore();

    async function fetchDealStages() {
        try {
            const response = await axios.get('/crm/deal-stages');
            store.dealStages = response.data.stages;
        } catch {
            store.apiError = 'Failed to load deal stages.';
        }
    }

    async function submitForm() {
        store.resetMessages();
        store.loading = true;

        try {
            const response = await axios.post('/crm/deals', { ...store.form });
            const message = response.data.message;
            store.resetForm();
            store.success = true;
            store.successMessage = message;
            await fetchDealStages();
        } catch (error) {
            if (error.response?.status === 422 && error.response.data.errors) {
                Object.assign(store.errors, error.response.data.errors);
            } else if (error.response?.data?.message) {
                store.apiError = error.response.data.message;
            } else {
                store.apiError = 'An unexpected error occurred. Please try again.';
            }
        } finally {
            store.loading = false;
        }
    }

    return {
        fetchDealStages,
        submitForm,
    };
}
