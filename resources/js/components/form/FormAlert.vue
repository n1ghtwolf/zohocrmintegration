<template>
    <div v-if="message" class="rounded-lg border px-4 py-3 text-sm" :class="classes">
        <p>{{ message }}</p>
    </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
    message: { type: String, default: '' },
    type: { type: String, default: 'success', validator: v => ['success', 'error'].includes(v) },
});

const classes = computed(() => ({
    'border-green-200 bg-green-50 text-green-800': props.type === 'success',
    'border-red-200 bg-red-50 text-red-800': props.type === 'error',
}));
</script>
