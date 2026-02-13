<template>
    <fieldset>
        <legend class="text-lg font-semibold text-gray-900 mb-4">Account Information</legend>
        <div class="space-y-4">
            <BaseInput
                id="account_name"
                v-model="store.form.account_name"
                label="Account Name"
                placeholder="Enter account name"
                :error="store.errors.account_name?.[0] ?? ''"
                :required="true"
            />
            <BaseInput
                id="account_website"
                v-model="store.form.account_website"
                label="Website"
                type="url"
                placeholder="https://example.com"
                :error="store.errors.account_website?.[0] ?? ''"
            />
            <BaseInput
                id="account_phone"
                v-model="store.form.account_phone"
                label="Phone"
                type="tel"
                placeholder="+1 (555) 123-4567"
                :error="store.errors.account_phone?.[0] ?? ''"
            />
        </div>
    </fieldset>
</template>

<script setup>
import BaseInput from '../ui/BaseInput.vue';
import { useCrmFormStore } from '../../stores/crmForm';

const store = useCrmFormStore();
</script>
