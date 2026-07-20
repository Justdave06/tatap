<script setup lang="ts">
import { Check } from '@lucide/vue';
import { ref, onMounted } from 'vue';
import { useTatap } from '@/composables/useTatap';

defineProps<{
    amount: number;
    message: string;
}>();

const emit = defineEmits<{
    dismiss: [];
}>();

const { formatCurrency } = useTatap();
const show = ref(false);

onMounted(() => {
    requestAnimationFrame(() => {
        show.value = true;
    });

    setTimeout(() => {
        emit('dismiss');
    }, 4000);
});
</script>

<template>
    <div
        class="fixed inset-0 z-[110] flex items-center justify-center animate-fade-in"
        :class="show ? 'bg-black/60' : 'bg-transparent'"
    >
        <div
            class="mx-8 w-full max-w-sm rounded-3xl bg-white p-8 shadow-2xl transition-all duration-500 ease-[cubic-bezier(0.25,1,0.5,1)]"
            :class="show ? 'scale-100 opacity-100' : 'scale-90 opacity-0'"
        >
            <div class="flex flex-col items-center text-center">
                <div class="mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-[#34D399]/10">
                    <svg class="h-20 w-20" viewBox="0 0 80 80">
                        <circle
                            cx="40"
                            cy="40"
                            r="36"
                            fill="none"
                            stroke="#34D399"
                            stroke-width="3"
                            class="animate-checkmark-draw"
                            stroke-linecap="round"
                        />
                        <Check
                            class="h-10 w-10 text-[#34D399]"
                            :stroke-width="3"
                            style="transform: translate(15px, 15px)"
                        />
                    </svg>
                </div>

                <h3 class="text-xl font-bold text-[#1C1C1E]">
                    Payment Successful
                </h3>

                <div class="mt-4 w-full rounded-xl bg-[#F2F2F7] p-4">
                    <p class="text-sm text-gray-500">
                        {{ message }}
                    </p>
                    <p class="mt-1 text-2xl font-bold text-[#10B981]">
                        {{ formatCurrency(amount) }}
                    </p>
                </div>

                <p class="mt-3 text-xs text-gray-400">
                    Deducted via Tatap Scan
                </p>

                <button
                    type="button"
                    class="mt-6 w-full rounded-xl bg-[#10B981] py-3 text-sm font-semibold text-white transition-all duration-200 hover:bg-[#059669] active:scale-[0.98]"
                    @click="emit('dismiss')"
                >
                    Done
                </button>
            </div>
        </div>
    </div>
</template>
