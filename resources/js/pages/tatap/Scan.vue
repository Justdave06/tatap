<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle, XCircle } from '@lucide/vue';
import { ref } from 'vue';
import AmountDisplay from '@/components/tatap/AmountDisplay.vue';
import NumericKeypad from '@/components/tatap/NumericKeypad.vue';
import ScanOverlay from '@/components/tatap/ScanOverlay.vue';
import SuccessOverlay from '@/components/tatap/SuccessOverlay.vue';
import { useTatap } from '@/composables/useTatap';

const { processPayment } = useTatap();

type Phase = 'keypad' | 'reference' | 'success' | 'failed';

const phase = ref<Phase>('keypad');
const amountString = ref('');
const showScanner = ref(false);
const referenceInput = ref('');
const errorMessage = ref('');
const successAmount = ref(0);
const successMessage = ref('');
const failedMessage = ref('');

function handleKeyPress(key: string) {
    if (key === '.' && amountString.value.includes('.')) {
        return;
    }

    if (key === '.' && amountString.value === '') {
        amountString.value = '0.';

        return;
    }

    if (amountString.value.includes('.') && amountString.value.split('.')[1]?.length >= 2) {
        return;
    }

    amountString.value += key;
    errorMessage.value = '';
}

function handleClear() {
    amountString.value = '';
    errorMessage.value = '';
}

function handleScan() {
    const num = parseFloat(amountString.value);

    if (isNaN(num) || num <= 0) {
        errorMessage.value = 'Please enter a valid amount first';

        return;
    }

    showScanner.value = true;
}

function handleScanDetected(value: string) {
    showScanner.value = false;

    try {
        const parsed = JSON.parse(value);

        if (parsed.customer_id && parsed.secure_token) {
            phase.value = 'reference';
        } else {
            errorMessage.value = 'Invalid Tatap QR code detected';
        }
    } catch {
        errorMessage.value = 'Could not read QR code. Please try again.';
    }
}

function handleSubmitReference() {
    const num = parseFloat(amountString.value);
    const result = processPayment(num, referenceInput.value);

    if (result.success) {
        successAmount.value = num;
        successMessage.value = result.message;
        phase.value = 'success';
        amountString.value = '';
        referenceInput.value = '';
    } else {
        failedMessage.value = result.message;
        phase.value = 'failed';
    }
}

function handleSuccessDismiss() {
    phase.value = 'keypad';
    router.visit('/tatap', { preserveState: true });
}

function handleRetryFromFailed() {
    phase.value = 'reference';
    failedMessage.value = '';
    referenceInput.value = '';
}
</script>

<template>
    <Head title="Receive Payment" />

    <!-- Phase: Keypad — Merchant enters amount -->
    <div v-if="phase === 'keypad'" class="flex flex-col px-5 pt-4">
        <div class="mb-4 flex items-center gap-3">
            <button
                type="button"
                class="flex h-10 w-10 items-center justify-center rounded-xl bg-gray-100 transition-colors hover:bg-gray-200"
                @click="router.visit('/tatap', { preserveState: true })"
            >
                <ArrowLeft class="h-5 w-5 text-[#1C1C1E]" />
            </button>
            <div>
                <h1 class="text-lg font-bold text-[#1C1C1E]">Receive Payment</h1>
                <p class="text-xs text-gray-400">Enter amount, then scan customer's QR</p>
            </div>
        </div>

        <AmountDisplay :amount="amountString" />

        <p
            v-if="errorMessage"
            class="mb-4 rounded-xl bg-red-50 p-3 text-center text-sm text-red-500"
        >
            {{ errorMessage }}
        </p>

        <NumericKeypad
            @press="handleKeyPress"
            @clear="handleClear"
        />

        <button
            type="button"
            class="mt-6 flex w-full items-center justify-center gap-3 rounded-2xl py-4 text-base font-semibold text-white shadow-[0_4px_16px_rgba(16,185,129,0.3)] transition-all duration-300 ease-[cubic-bezier(0.25,1,0.5,1)]"
            :class="[
                parseFloat(amountString) > 0
                    ? 'bg-[#10B981] hover:bg-[#059669] active:scale-[0.98]'
                    : 'bg-gray-200 text-gray-400 cursor-not-allowed shadow-none',
            ]"
            :disabled="isNaN(parseFloat(amountString)) || parseFloat(amountString) <= 0"
            @click="handleScan"
        >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125-1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z" />
            </svg>
            Scan Customer QR
        </button>
    </div>

    <!-- Phase: Reference Number Input — Merchant enters payment reference -->
    <div v-if="phase === 'reference'" class="flex flex-col px-5 pt-4">
        <div class="mb-6 flex items-center gap-3">
            <button
                type="button"
                class="flex h-10 w-10 items-center justify-center rounded-xl bg-gray-100 transition-colors hover:bg-gray-200"
                @click="phase = 'keypad'"
            >
                <ArrowLeft class="h-5 w-5 text-[#1C1C1E]" />
            </button>
            <div>
                <h1 class="text-lg font-bold text-[#1C1C1E]">Payment Reference</h1>
                <p class="text-xs text-gray-400">Enter the reference number from the transfer</p>
            </div>
        </div>

        <div class="rounded-2xl bg-[#F2F2F7] p-5 text-center">
            <p class="text-xs text-gray-400">Amount to Charge</p>
            <p class="mt-1 text-2xl font-bold text-[#1C1C1E]">₱{{ parseFloat(amountString).toFixed(2) }}</p>
        </div>

        <div class="mt-5 space-y-3">
            <p class="text-sm font-semibold text-[#1C1C1E]">Reference Number</p>
            <input
                v-model="referenceInput"
                type="text"
                placeholder="e.g. GCASH-20260720-1234"
                class="w-full rounded-xl border-2 border-gray-100 bg-[#F2F2F7] px-4 py-4 font-mono text-sm font-bold uppercase text-[#1C1C1E] tracking-wider transition-colors focus:border-[#10B981] focus:outline-none"
                @keyup.enter="handleSubmitReference"
            />
            <p class="text-xs text-gray-400">
                Format: CHANNEL-YYYYMMDD-XXXX (e.g., GCASH-20260720-1234)
            </p>
        </div>

        <p
            v-if="failedMessage"
            class="mt-4 rounded-xl bg-red-50 p-3 text-center text-sm text-red-500"
        >
            {{ failedMessage }}
        </p>

        <button
            type="button"
            class="mt-6 w-full rounded-2xl py-4 text-base font-semibold text-white transition-all duration-300 ease-[cubic-bezier(0.25,1,0.5,1)]"
            :class="[
                referenceInput.trim().length > 0
                    ? 'bg-[#10B981] shadow-[0_4px_16px_rgba(16,185,129,0.3)] hover:bg-[#059669] active:scale-[0.98]'
                    : 'bg-gray-200 text-gray-400 cursor-not-allowed',
            ]"
            :disabled="referenceInput.trim().length === 0"
            @click="handleSubmitReference"
        >
            Confirm &amp; Receive
        </button>
    </div>

    <!-- Phase: Success — Merchant received payment -->
    <div v-if="phase === 'success'" class="flex flex-col items-center px-5 pt-16">
        <div class="mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-[#10B981]/10">
            <CheckCircle class="h-12 w-12 text-[#10B981]" />
        </div>
        <h2 class="text-xl font-bold text-[#1C1C1E]">Payment Received</h2>
        <p class="mt-2 text-sm text-gray-400">{{ successMessage }}</p>
        <button
            type="button"
            class="mt-8 w-full rounded-2xl bg-[#10B981] py-4 text-base font-semibold text-white shadow-[0_4px_16px_rgba(16,185,129,0.3)] transition-all duration-200 hover:bg-[#059669] active:scale-[0.98]"
            @click="handleSuccessDismiss"
        >
            Back to Wallet
        </button>
    </div>

    <!-- Phase: Failed — Reference mismatch -->
    <div v-if="phase === 'failed'" class="flex flex-col items-center px-5 pt-16">
        <div class="mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-red-50">
            <XCircle class="h-12 w-12 text-red-500" />
        </div>
        <h2 class="text-xl font-bold text-[#1C1C1E]">Payment Failed</h2>
        <p class="mt-2 text-center text-sm text-gray-400">{{ failedMessage }}</p>
        <div class="mt-8 flex w-full gap-3">
            <button
                type="button"
                class="flex-1 rounded-2xl border border-gray-200 bg-white py-4 text-base font-semibold text-[#1C1C1E] transition-all duration-200 hover:bg-gray-50 active:scale-[0.98]"
                @click="handleSuccessDismiss"
            >
                Cancel
            </button>
            <button
                type="button"
                class="flex-1 rounded-2xl bg-[#10B981] py-4 text-base font-semibold text-white shadow-[0_4px_16px_rgba(16,185,129,0.3)] transition-all duration-200 hover:bg-[#059669] active:scale-[0.98]"
                @click="handleRetryFromFailed"
            >
                Try Again
            </button>
        </div>
    </div>

    <ScanOverlay
        v-if="showScanner"
        @detected="handleScanDetected"
        @close="showScanner = false"
    />

    <SuccessOverlay
        v-if="phase === 'success'"
        :amount="successAmount"
        :message="successMessage"
        @dismiss="handleSuccessDismiss"
    />
</template>
