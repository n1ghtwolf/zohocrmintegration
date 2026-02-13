import './bootstrap';
import { createApp } from 'vue';
import { createPinia } from 'pinia';
import CrmForm from './components/CrmForm.vue';

const app = createApp(CrmForm);
app.use(createPinia());
app.mount('#app');
