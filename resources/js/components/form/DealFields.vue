<template>
    <fieldset>
        <legend class="text-lg font-semibold text-gray-900 mb-4">Deal Information</legend>
        <div class="space-y-4">
            <BaseInput
                id="deal_name"
                v-model="store.form.deal_name"
                label="Deal Name"
                placeholder="Enter deal name"
                :error="store.errors.deal_name?.[0] ?? ''"
                :required="true"
            />
            <BaseSelect
                id="deal_stage"
                v-model="store.form.deal_stage"
                label="Deal Stage"
                :options="store.dealStages"
                placeholder="Select a stage"
                :error="store.errors.deal_stage?.[0] ?? ''"
                :required="true"
            />
        </div>
    </fieldset>
</template>

<script setup>
import BaseInput from '../ui/BaseInput.vue';
import BaseSelect from '../ui/BaseSelect.vue';
import { useCrmFormStore } from '../../stores/crmForm';

const store = useCrmFormStore();
</script>
