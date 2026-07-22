<script setup lang="ts">
import { computed } from 'vue';
import { useTatap } from '@/composables/useTatap';

const props = defineProps<{
    amount: string;
}>();

const { formatCurrency } = useTatap();

const displayValue = computed(() => {
    const num = parseFloat(props.amount);

    if (isNaN(num) || props.amount === '') {
        return '₱0.00';
    }

    return formatCurrency(num);
});

const isValid = computed(() => {
    const num = parseFloat(props.amount);

    return !isNaN(num) && num > 0;
});
</script>

<template>
    <div class="flex flex-col items-center gap-2 py-6">
        <p class="text-sm font-medium text-gray-400">Enter Amount</p>
        <p
            class="text-3xl font-bold tracking-tight transition-colors duration-300 ease-[cubic-bezier(0.25,1,0.5,1)] sm:text-5xl"
            :class="isValid ? 'text-[#10B981]' : 'text-[#1C1C1E]'"
        >
            {{ displayValue }}
        </p>
        <div
            v-if="amount.length > 0"
            class="h-0.5 w-16 rounded-full transition-all duration-300 ease-[cubic-bezier(0.25,1,0.5,1)]"
            :class="isValid ? 'w-24 bg-[#34D399]' : 'w-16 bg-gray-200'"
        />
    </div>
</template>
