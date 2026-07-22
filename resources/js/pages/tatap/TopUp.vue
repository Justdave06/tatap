<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle, Loader2 } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import ChannelSelector from '@/components/tatap/ChannelSelector.vue';
import { useTatap } from '@/composables/useTatap';
import type { Channel } from '@/types/tatap';

const { channels, calculateTopUpBreakdown, completeTopUp, formatCurrency } = useTatap();
const basePath = '/tatap';

type Step = 'amount' | 'processing' | 'success';

const step = ref<Step>('amount');
const amountInput = ref('');
const selectedChannel = ref<Channel | null>(null);
const processingText = ref('');
const successRef = ref('');
const successCredited = ref(0);

const breakdown = computed(() => {
    const num = parseFloat(amountInput.value);

    if (isNaN(num) || num <= 0) {
        return { total: 0, fee: 0, credited: 0 };
    }

    return calculateTopUpBreakdown(num);
});

const isValid = computed(() => {
    const num = parseFloat(amountInput.value);

    return !isNaN(num) && num > 0 && selectedChannel.value !== null;
});

function handleAmountInput(event: Event) {
    const input = event.target as HTMLInputElement;
    const raw = input.value.replace(/[^0-9.]/g, '');
    const parts = raw.split('.');

    if (parts.length > 2) {
        return;
    }

    if (parts[1] && parts[1].length > 2) {
        return;
    }

    amountInput.value = raw;
}

function handleChannelSelect(channel: Channel) {
    selectedChannel.value = channel;
}

async function handleProceed() {
    if (!isValid.value || !selectedChannel.value) {
        return;
    }

    const num = parseFloat(amountInput.value);
    const channel = selectedChannel.value;

    // Step 1: Show processing
    step.value = 'processing';
    processingText.value = `Redirecting to ${channel.name}...`;
    await sleep(1500);

    processingText.value = `Opening ${channel.name} payment page...`;
    await sleep(1500);

    processingText.value = `Processing payment of ${formatCurrency(num)}...`;
    await sleep(2000);

    // Step 2: Complete the top-up
    const result = await completeTopUp(num, channel.id, channel.name);

    if (result.success) {
        successRef.value = result.refNumber;
        successCredited.value = result.credited;
        step.value = 'success';
        toast.success(result.message, { duration: 3000 });
    } else {
        step.value = 'amount';
        toast.error(result.message, { duration: 3000 });
    }
}

function handleDone() {
    router.visit(basePath, { preserveState: true });
}

function sleep(ms: number): Promise<void> {
    return new Promise((resolve) => setTimeout(resolve, ms));
}
</script>

<template>
    <Head title="Top Up" />

    <div class="px-5 pt-4">
        <div class="mb-6 flex items-center gap-3">
            <button
                type="button"
                class="flex h-10 w-10 items-center justify-center rounded-xl bg-gray-100 transition-colors hover:bg-gray-200"
                @click="step === 'amount' ? router.visit(basePath, { preserveState: true }) : undefined"
            >
                <ArrowLeft class="h-5 w-5 text-[#1C1C1E]" />
            </button>
            <div>
                <h1 class="text-lg font-bold text-[#1C1C1E]">Top Up Wallet</h1>
                <p class="text-xs text-gray-400">Add funds via GCash, Maya, or GoTyme</p>
            </div>
        </div>

        <!-- Step: Amount + Channel -->
        <div v-if="step === 'amount'" class="space-y-5">
            <div class="rounded-2xl bg-white p-5 shadow-[0_2px_12px_rgba(0,0,0,0.06)]">
                <p class="mb-3 text-sm font-semibold text-[#1C1C1E]">Amount to Top Up</p>
                <div class="relative">
                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-lg font-bold text-gray-300">₱</span>
                    <input
                        type="text"
                        inputmode="decimal"
                        placeholder="0.00"
                        :value="amountInput"
                        class="w-full rounded-xl border-2 border-gray-100 bg-[#F2F2F7] py-4 pl-8 pr-4 text-left text-2xl font-bold text-[#1C1C1E] transition-colors focus:border-[#10B981] focus:outline-none"
                        @input="handleAmountInput"
                    />
                </div>
            </div>

            <div
                v-if="breakdown.total > 0"
                class="animate-scale-in rounded-2xl bg-[#F2F2F7] p-5"
            >
                <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-gray-400">
                    Fee Breakdown
                </p>
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-500">Total Amount Sent</span>
                        <span class="text-sm font-semibold text-[#1C1C1E]">{{ formatCurrency(breakdown.total) }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-500">Processing Fee (2%)</span>
                        <span class="text-sm font-semibold text-red-500">-{{ formatCurrency(breakdown.fee) }}</span>
                    </div>
                    <div class="border-t border-gray-200 pt-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-gray-600">Amount to be Credited</span>
                            <span class="text-lg font-bold text-[#10B981]">{{ formatCurrency(breakdown.credited) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl bg-white p-5 shadow-[0_2px_12px_rgba(0,0,0,0.06)]">
                <p class="mb-3 text-sm font-semibold text-[#1C1C1E]">Select Channel</p>
                <ChannelSelector
                    :channels="channels"
                    :selected="selectedChannel"
                    @select="handleChannelSelect"
                />
            </div>

            <button
                type="button"
                class="w-full rounded-2xl py-4 text-base font-semibold text-white transition-all duration-300 ease-[cubic-bezier(0.25,1,0.5,1)]"
                :class="[
                    isValid
                        ? 'bg-[#10B981] shadow-[0_4px_16px_rgba(16,185,129,0.3)] hover:bg-[#059669] active:scale-[0.98]'
                        : 'bg-gray-200 text-gray-400 cursor-not-allowed',
                ]"
                :disabled="!isValid"
                @click="handleProceed"
            >
                Proceed to Payment
            </button>
        </div>

        <!-- Step: Processing (simulated redirect) -->
        <div v-if="step === 'processing'" class="flex flex-col items-center py-16">
            <div class="mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-[#10B981]/10">
                <Loader2 class="h-10 w-10 animate-spin text-[#10B981]" />
            </div>
            <p class="text-center text-base font-semibold text-[#1C1C1E]">
                {{ processingText }}
            </p>
            <p class="mt-2 text-center text-sm text-gray-400">
                Please do not close this page
            </p>
        </div>

        <!-- Step: Success -->
        <div v-if="step === 'success'" class="flex flex-col items-center py-10">
            <div class="mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-[#10B981]/10">
                <CheckCircle class="h-12 w-12 text-[#10B981]" />
            </div>

            <h2 class="text-xl font-bold text-[#1C1C1E]">Payment Successful</h2>
            <p class="mt-2 text-sm text-gray-400">Your wallet has been credited</p>

            <div class="mt-6 w-full rounded-2xl bg-[#F2F2F7] p-5">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-500">Amount Received</span>
                        <span class="text-lg font-bold text-[#10B981]">{{ formatCurrency(successCredited) }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-500">Channel</span>
                        <span class="text-sm font-semibold text-[#1C1C1E]">{{ selectedChannel?.name }}</span>
                    </div>
                    <div class="border-t border-gray-200 pt-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-500">Reference Number</span>
                            <span class="font-mono text-xs font-bold text-[#1C1C1E]">{{ successRef }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <button
                type="button"
                class="mt-8 w-full rounded-2xl bg-[#10B981] py-4 text-base font-semibold text-white shadow-[0_4px_16px_rgba(16,185,129,0.3)] transition-all duration-200 hover:bg-[#059669] active:scale-[0.98]"
                @click="handleDone"
            >
                Back to Wallet
            </button>
        </div>
    </div>
</template>
