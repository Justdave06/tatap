<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle, XCircle, Lock } from '@lucide/vue';
import { ref, onMounted, watch } from 'vue';
import AmountDisplay from '@/components/tatap/AmountDisplay.vue';
import NumericKeypad from '@/components/tatap/NumericKeypad.vue';
import PinInput from '@/components/tatap/PinInput.vue';
import ScanOverlay from '@/components/tatap/ScanOverlay.vue';
import { useTatap } from '@/composables/useTatap';

const { processPayment, initWallet, fetchBalance, getMyTatapId } = useTatap();

const page = usePage<{ user: { name: string; id: string; balance: number } }>();

const basePath = '/tatap';

type Phase = 'keypad' | 'scanning' | 'processing' | 'pin_entry' | 'success' | 'failed';

const phase = ref<Phase>('keypad');
const amountString = ref('');
const showScanner = ref(false);
const errorMessage = ref('');
const successAmount = ref(0);
const successMessage = ref('');
const failedMessage = ref('');

const customerPin = ref('');
const pinReason = ref('');
const pinError = ref('');
const pinProcessing = ref(false);

const scanData = ref<{ customerTatapId: string; amount: number } | null>(null);

let audioCtx: AudioContext | null = null;

function getAudioCtx(): AudioContext | null {
    if (audioCtx) return audioCtx;
    try {
        audioCtx = new (window.AudioContext || (window as any).webkitAudioContext)();
        return audioCtx;
    } catch { return null; }
}

function playSuccessSound() {
    try {
        const ctx = getAudioCtx();
        if (!ctx) return;
        if (ctx.state === 'suspended') ctx.resume();
        const oscillator = ctx.createOscillator();
        const gain = ctx.createGain();
        oscillator.connect(gain);
        gain.connect(ctx.destination);
        oscillator.type = 'sine';
        oscillator.frequency.setValueAtTime(880, ctx.currentTime);
        oscillator.frequency.setValueAtTime(1100, ctx.currentTime + 0.08);
        gain.gain.setValueAtTime(1.0, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.25);
        oscillator.start(ctx.currentTime);
        oscillator.stop(ctx.currentTime + 0.25);
    } catch { /* audio not available */ }
}

function vibrate() {
    try { if (navigator.vibrate) navigator.vibrate(200); } catch { /* vibrate not available */ }
}

onMounted(() => {
    const userData = page.props.user;

    if (userData) {
        initWallet(userData);
    }
});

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

async function handleScanDetected(value: string) {
    showScanner.value = false;
    phase.value = 'processing';

    try {
        const parsed = JSON.parse(value);

        if (!parsed.customer_id || !parsed.secure_token) {
            failedMessage.value = 'Invalid Tatap QR code detected';
            phase.value = 'failed';

            return;
        }

        playSuccessSound();

        const customerTatapId = parsed.customer_id;
        const merchantTatapId = getMyTatapId();
        const num = parseFloat(amountString.value);

        scanData.value = { customerTatapId, amount: num };

        const result = await processPayment(customerTatapId, merchantTatapId, num);

        if (result.requiresPin) {
            pinReason.value = result.reason || '';
            customerPin.value = '';
            pinError.value = '';
            phase.value = 'pin_entry';

            return;
        }

        if (result.success) {
            successAmount.value = num;
            successMessage.value = result.message;
            phase.value = 'success';
            amountString.value = '';
        } else {
            failedMessage.value = result.message;
            phase.value = 'failed';
        }
    } catch (e) {
        failedMessage.value = e instanceof SyntaxError
            ? 'Invalid QR code format. Please try again.'
            : 'Could not read QR code. Please try again.';
        phase.value = 'failed';
    }
}

let pinTimeout: ReturnType<typeof setTimeout> | null = null;

watch(phase, (val) => {
    if (val === 'failed') vibrate();
});

watch(customerPin, (val) => {
    if (val.length === 4 && !pinProcessing.value && phase.value === 'pin_entry') {
        handlePinSubmit(val);
    }
});

async function handlePinSubmit(pin: string) {
    if (!scanData.value || pinProcessing.value) return;

    pinProcessing.value = true;
    pinError.value = '';

    pinTimeout = setTimeout(() => {
        pinProcessing.value = false;
        pinError.value = 'Request timed out. Please try again.';
    }, 10000);

    try {
        const result = await processPayment(
            scanData.value.customerTatapId,
            getMyTatapId(),
            scanData.value.amount,
            pin,
        );

        if (pinTimeout) clearTimeout(pinTimeout);
        pinProcessing.value = false;

        if (result.requiresPin) {
            pinError.value = 'PIN is required for this transaction';
            return;
        }

        if (result.success) {
            successAmount.value = scanData.value.amount;
            successMessage.value = result.message;
            phase.value = 'success';
            amountString.value = '';
        } else {
            failedMessage.value = result.message;
            phase.value = 'failed';
        }
    } catch (e) {
        if (pinTimeout) clearTimeout(pinTimeout);
        pinProcessing.value = false;
        failedMessage.value = 'Network error. Please try again.';
        phase.value = 'failed';
    }
}

function handlePinCancel() {
    phase.value = 'keypad';
    customerPin.value = '';
    pinError.value = '';
    scanData.value = null;
}

function handleSuccessDismiss() {
    phase.value = 'keypad';
    router.visit(basePath, { preserveState: true });
}

function handleRetryFromFailed() {
    phase.value = 'keypad';
    failedMessage.value = '';
    scanData.value = null;
}
</script>

<template>
    <Head title="Scan to receive payment" />

    <!-- Phase: Keypad — Enter amount, then scan QR -->
    <div v-if="phase === 'keypad'" class="flex flex-col px-5 pt-4">
        <div class="mb-4 flex items-center gap-3">
            <button
                type="button"
                class="flex h-10 w-10 items-center justify-center rounded-xl bg-gray-100 transition-colors hover:bg-gray-200"
                @click="router.visit(basePath, { preserveState: true })"
            >
                <ArrowLeft class="h-5 w-5 text-[#1C1C1E]" />
            </button>
            <div>
                <h1 class="text-lg font-bold text-[#1C1C1E]">Scan to receive payment</h1>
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
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125-1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125-1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125-1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z" />
            </svg>
            Scan Customer QR
        </button>
    </div>

    <!-- Phase: Processing -->
    <div v-if="phase === 'processing'" class="flex flex-col items-center px-5 pt-24">
        <div class="mb-5 h-16 w-16 animate-spin rounded-full border-4 border-gray-200 border-t-[#10B981]" />
        <h2 class="text-lg font-bold text-[#1C1C1E]">Processing Payment...</h2>
        <p class="mt-2 text-sm text-gray-400">Please wait</p>
    </div>

    <!-- Phase: PIN Entry — Customer enters PIN on merchant's phone -->
    <div v-if="phase === 'pin_entry'" class="flex flex-col px-5 pt-4">
        <div class="mb-2 flex items-center gap-3">
            <button
                type="button"
                class="flex h-10 w-10 items-center justify-center rounded-xl bg-gray-100 transition-colors hover:bg-gray-200"
                @click="handlePinCancel"
            >
                <ArrowLeft class="h-5 w-5 text-[#1C1C1E]" />
            </button>
            <div>
                <h1 class="text-lg font-bold text-[#1C1C1E]">Enter PIN</h1>
                <p class="text-xs text-gray-400">
                    {{ pinReason === 'amount_exceeded'
                        ? 'PIN required for payments over ₱100'
                        : 'PIN required — too many scan attempts'
                    }}
                </p>
            </div>
        </div>

        <!-- Amount context -->
        <div class="my-4 flex flex-col items-center gap-1">
            <p class="text-sm text-gray-400">Amount to pay</p>
            <p class="text-2xl font-bold text-[#10B981]">
                ₱{{ scanData?.amount.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}
            </p>
        </div>

        <div class="mt-2 flex flex-col items-center gap-2">
            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-[#10B981]/10">
                <Lock class="h-6 w-6 text-[#10B981]" />
            </div>
            <p class="text-sm font-medium text-[#1C1C1E]">Customer: Enter your 4-digit PIN</p>
        </div>

        <div class="mt-4">
            <PinInput
                v-model="customerPin"
                :length="4"
                :disabled="pinProcessing"
            />
        </div>

        <p
            v-if="pinError"
            class="mt-4 rounded-xl bg-red-50 p-3 text-center text-sm text-red-500"
        >
            {{ pinError }}
        </p>

        <div v-if="pinProcessing" class="mt-4 flex flex-col items-center gap-2">
            <div class="h-8 w-8 animate-spin rounded-full border-3 border-gray-200 border-t-[#10B981]" />
            <p class="text-sm text-gray-400">Verifying PIN...</p>
        </div>
    </div>

    <!-- Phase: Success — Payment received -->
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

    <!-- Phase: Failed -->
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
                Scan Again
            </button>
        </div>
    </div>

    <ScanOverlay
        v-if="showScanner"
        @detected="handleScanDetected"
        @close="showScanner = false"
    />
</template>
