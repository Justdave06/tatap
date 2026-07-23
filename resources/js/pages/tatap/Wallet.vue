<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Banknote,
    CheckCircle,
    Clock,
    HandCoins,
    ImagePlus,
    Loader2,
    PlusCircle,
    ScanLine,
    X,
} from '@lucide/vue';
import QrcodeVue from 'qrcode.vue';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { toast } from 'vue-sonner';
import ChannelSelector from '@/components/tatap/ChannelSelector.vue';
import TransactionItem from '@/components/tatap/TransactionItem.vue';
import WalletCard from '@/components/tatap/WalletCard.vue';
import { useTatap } from '@/composables/useTatap';
import type { Channel } from '@/types/tatap';

const {
    getRecentTransactions,
    getQrPayload,
    userId,
    channels,
    state,
    formatCurrency,
    initWallet,
    fetchBalance,
    cashOut,
    cashoutMin,
    cashoutMax,
    calculateTopUpBreakdown,
    requestTopUp,
} = useTatap();

const basePath = '/tatap';
const recentTransactions = getRecentTransactions(5);
const qrValue = getQrPayload();
const page = usePage<{ user: { name: string; id: string; balance: number }; gcash_qr_url: string }>();
const gcashQrUrl = page.props.gcash_qr_url;

// Bottom sheet visibility
const showReceiveSheet = ref(false);
const showTopUpSheet = ref(false);
const showCashOutSheet = ref(false);

// Top Up state
type TopUpStep = 'amount' | 'qr' | 'pending';
const topUpStep = ref<TopUpStep>('amount');
const topUpAmount = ref('');
const selectedTopUpChannel = ref<Channel | null>(null);
const topUpPendingRef = ref('');
const topUpPendingProcessing = ref(false);
const topUpReceiptFile = ref<File | null>(null);
const topUpReceiptPreview = ref<string | null>(null);

const topUpBreakdown = computed(() => {
    const num = parseFloat(topUpAmount.value);

    if (isNaN(num) || num <= 0) {
return { total: 0, fee: 0, credited: 0 };
}

    return calculateTopUpBreakdown(num);
});

const isTopUpValid = computed(() => {
    const num = parseFloat(topUpAmount.value);

    return !isNaN(num) && num > 0 && selectedTopUpChannel.value !== null;
});

function handleTopUpAmountInput(event: Event) {
    const input = event.target as HTMLInputElement;
    const raw = input.value.replace(/[^0-9.]/g, '');
    const parts = raw.split('.');

    if (parts.length > 2) {
return;
}

    if (parts[1] && parts[1].length > 2) {
return;
}

    topUpAmount.value = raw;
}

function handleTopUpShowQr() {
    if (!isTopUpValid.value) {
return;
}

    topUpStep.value = 'qr';
}

function handleTopUpReceiptSelected(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    if (!file) {
return;
}

    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
        toast.error('Please select a JPG, PNG, or WEBP image');

        return;
    }

    if (file.size > 5 * 1024 * 1024) {
        toast.error('Image must be under 5MB');

        return;
    }

    topUpReceiptFile.value = file;
    topUpReceiptPreview.value = URL.createObjectURL(file);
}

function topUpClearReceipt() {
    topUpReceiptFile.value = null;
    topUpReceiptPreview.value = null;
}

async function handleTopUpPaid() {
    if (!isTopUpValid.value || !selectedTopUpChannel.value || topUpPendingProcessing.value) {
return;
}

    topUpPendingProcessing.value = true;

    const num = parseFloat(topUpAmount.value);
    const channel = selectedTopUpChannel.value;
    const result = await requestTopUp(num, channel.id, channel.name, topUpReceiptFile.value ?? undefined);

    topUpPendingProcessing.value = false;

    if (result.success) {
        topUpPendingRef.value = result.refNumber;
        topUpStep.value = 'pending';
        toast.success(result.message, { duration: 4000 });
    } else {
        toast.error(result.message, { duration: 3000 });
    }
}

function closeTopUpSheet() {
    showTopUpSheet.value = false;
    topUpStep.value = 'amount';
    topUpAmount.value = '';
    selectedTopUpChannel.value = null;
    topUpPendingRef.value = '';
    topUpPendingProcessing.value = false;
    topUpReceiptFile.value = null;
    topUpReceiptPreview.value = null;
}

// Cash Out state
const cashOutAmount = ref('');
const selectedCashOutChannel = ref<Channel | null>(null);
const cashOutProcessing = ref(false);
const cashOutSuccess = ref(false);
const cashOutError = ref('');

const isCashOutValid = computed(() => {
    const num = parseFloat(cashOutAmount.value);

    return !isNaN(num) && num >= cashoutMin && num <= cashoutMax && selectedCashOutChannel.value !== null && num <= state.balance;
});

function handleCashOutAmountInput(event: Event) {
    const input = event.target as HTMLInputElement;
    const raw = input.value.replace(/[^0-9.]/g, '');
    const parts = raw.split('.');

    if (parts.length > 2) {
return;
}

    if (parts[1] && parts[1].length > 2) {
return;
}

    cashOutAmount.value = raw;
    cashOutError.value = '';
}

async function handleCashOut() {
    if (!isCashOutValid.value || !selectedCashOutChannel.value) {
return;
}

    const num = parseFloat(cashOutAmount.value);
    cashOutProcessing.value = true;
    await new Promise((resolve) => setTimeout(resolve, 1500));
    const result = await cashOut(num, selectedCashOutChannel.value.id, selectedCashOutChannel.value.name);
    cashOutProcessing.value = false;

    if (result.success) {
        cashOutSuccess.value = true;
        toast.success(result.message, { duration: 3000 });
    } else {
        cashOutError.value = result.message;
    }
}

function closeCashOutSheet() {
    showCashOutSheet.value = false;
    cashOutSuccess.value = false;
    cashOutAmount.value = '';
    selectedCashOutChannel.value = null;
    cashOutError.value = '';
}

// Balance polling
let balanceInterval: ReturnType<typeof setInterval> | null = null;

onMounted(() => {
    const userData = page.props.user;

    if (userData) {
initWallet(userData);
}

    balanceInterval = setInterval(() => fetchBalance(), 5000);
});

onUnmounted(() => {
    if (balanceInterval) {
clearInterval(balanceInterval);
}
});
</script>

<template>
    <Head title="Tatap Wallet" />

    <div class="space-y-5 px-5 pt-4">
        <WalletCard />

        <!-- 4 Uniform Action Buttons -->
        <div class="grid grid-cols-2 gap-3">
            <button
                type="button"
                class="group flex items-center gap-3 rounded-2xl bg-[#F2F2F7] p-4 transition-all duration-300 hover:bg-gray-200 active:scale-[0.98]"
                @click="router.visit(`${basePath}/scan`, { preserveState: true })"
            >
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#10B981]/10">
                    <ScanLine class="h-5 w-5 text-[#10B981]" />
                </div>
                <div class="min-w-0 text-left">
                    <p class="text-sm font-semibold text-[#1C1C1E]">Receive</p>

                </div>
            </button>

            <button
                type="button"
                class="group flex items-center gap-3 rounded-2xl bg-[#F2F2F7] p-4 transition-all duration-300 hover:bg-gray-200 active:scale-[0.98]"
                @click="showTopUpSheet = true"
            >
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#34D399]/10">
                    <PlusCircle class="h-5 w-5 text-[#34D399]" />
                </div>
                <div class="min-w-0 text-left">
                    <p class="text-sm font-semibold text-[#1C1C1E]">Top Up</p>
                    <p class="text-[10px] text-gray-400">Add funds</p>
                </div>
            </button>

            <button
                type="button"
                class="group flex items-center gap-3 rounded-2xl bg-[#F2F2F7] p-4 transition-all duration-300 hover:bg-gray-200 active:scale-[0.98]"
                @click="showReceiveSheet = true"
            >
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#3B82F6]/10">
                    <HandCoins class="h-5 w-5 text-[#3B82F6]" />
                </div>
                <div class="min-w-0 text-left">
                    <p class="text-sm font-semibold text-[#1C1C1E]">Pay</p>

                </div>
            </button>

            <button
                type="button"
                class="group flex items-center gap-3 rounded-2xl bg-[#F2F2F7] p-4 transition-all duration-300 hover:bg-gray-200 active:scale-[0.98]"
                @click="showCashOutSheet = true"
            >
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#F59E0B]/10">
                    <Banknote class="h-5 w-5 text-[#F59E0B]" />
                </div>
                <div class="min-w-0 text-left">
                    <p class="text-sm font-semibold text-[#1C1C1E]">Cash Out</p>
                </div>
            </button>
        </div>

        <!-- Recent Activity -->
        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-[#1C1C1E]">Recent Activity</h2>
                <button
                    type="button"
                    class="flex items-center gap-1 text-xs font-medium text-[#10B981] transition-colors hover:text-[#059669]"
                    @click="router.visit(`${basePath}/history`, { preserveState: true })"
                >
                    View All
                    <ArrowRight class="h-3 w-3" />
                </button>
            </div>

            <div v-if="recentTransactions.length > 0" class="space-y-2">
                <TransactionItem
                    v-for="tx in recentTransactions"
                    :key="tx.id"
                    :transaction="tx"
                />
            </div>

            <div v-else class="flex flex-col items-center gap-3 rounded-2xl bg-[#F2F2F7] py-10">
                <svg class="h-12 w-12 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" />
                </svg>
                <p class="text-sm text-gray-400">No transactions yet</p>
            </div>
        </div>
    </div>

    <!-- Receive QR Bottom Sheet -->
    <Teleport to="body">
        <Transition
            enter-active-class="transition-all duration-300 ease-[cubic-bezier(0.25,1,0.5,1)]"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-all duration-200 ease-[cubic-bezier(0.25,1,0.5,1)]"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="showReceiveSheet"
                class="fixed inset-0 z-[100] flex items-end justify-center bg-black/40 backdrop-blur-sm"
                @click.self="showReceiveSheet = false"
            >
                <Transition
                    enter-active-class="transition-all duration-300 ease-[cubic-bezier(0.25,1,0.5,1)]"
                    enter-from-class="translate-y-full"
                    enter-to-class="translate-y-0"
                    leave-active-class="transition-all duration-200 ease-[cubic-bezier(0.25,1,0.5,1)]"
                    leave-from-class="translate-y-0"
                    leave-to-class="translate-y-full"
                >
                    <div
                        v-if="showReceiveSheet"
                        class="w-full rounded-t-[28px] bg-white px-6 pt-4 pb-8 shadow-[0_-8px_32px_rgba(0,0,0,0.12)] max-h-[85vh] overflow-y-auto sm:max-w-[480px]"
                    >
                        <div class="mx-auto mb-4 h-1 w-10 rounded-full bg-gray-200" />

                        <div class="mb-5 flex items-center justify-between">
                            <h3 class="text-lg font-bold text-[#1C1C1E]">Your QR Code</h3>
                            <button
                                type="button"
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 transition-colors hover:bg-gray-200"
                                @click="showReceiveSheet = false"
                            >
                                <X class="h-4 w-4 text-gray-500" />
                            </button>
                        </div>

                        <div class="flex flex-col items-center gap-4">
                            <div class="rounded-2xl border-2 border-dashed border-gray-200 bg-gray-50 p-6">
                                <QrcodeVue
                                    :value="qrValue"
                                    :size="180"
                                    level="H"
                                    render-as="svg"
                                    foreground="#1C1C1E"
                                    background="transparent"
                                />
                            </div>

                            <div class="text-center">
                                <p class="text-sm font-semibold text-[#1C1C1E]">Your Tatap ID</p>
                                <p class="mt-1 font-mono text-lg font-bold tracking-wider text-[#10B981]">
                                    {{ userId }}
                                </p>
                            </div>

                            <p class="text-center text-xs text-gray-400">
                                Show this QR code to the merchant to pay
                            </p>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>

    <!-- Top Up Bottom Sheet -->
    <Teleport to="body">
        <Transition
            enter-active-class="transition-all duration-300 ease-[cubic-bezier(0.25,1,0.5,1)]"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-all duration-200 ease-[cubic-bezier(0.25,1,0.5,1)]"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="showTopUpSheet"
                class="fixed inset-0 z-[100] flex items-end justify-center bg-black/40 backdrop-blur-sm"
                @click.self="closeTopUpSheet"
            >
                <Transition
                    enter-active-class="transition-all duration-300 ease-[cubic-bezier(0.25,1,0.5,1)]"
                    enter-from-class="translate-y-full"
                    enter-to-class="translate-y-0"
                    leave-active-class="transition-all duration-200 ease-[cubic-bezier(0.25,1,0.5,1)]"
                    leave-from-class="translate-y-0"
                    leave-to-class="translate-y-full"
                >
                    <div
                        v-if="showTopUpSheet"
                        class="w-full max-h-[85vh] overflow-y-auto rounded-t-[28px] bg-white px-6 pt-4 pb-8 shadow-[0_-8px_32px_rgba(0,0,0,0.12)] sm:max-w-[480px]"
                    >
                        <div class="mx-auto mb-4 h-1 w-10 rounded-full bg-gray-200" />

                        <div class="mb-5 flex items-center justify-between">
                            <h3 class="text-lg font-bold text-[#1C1C1E]">Top Up Wallet</h3>
                            <button
                                type="button"
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 transition-colors hover:bg-gray-200"
                                @click="closeTopUpSheet"
                            >
                                <X class="h-4 w-4 text-gray-500" />
                            </button>
                        </div>

                        <!-- QR Code + Receipt Upload -->
                        <div v-if="topUpStep === 'qr'" class="space-y-4">
                            <div class="text-center">
                                <p class="text-sm font-semibold text-[#1C1C1E]">Pay via {{ selectedTopUpChannel?.name }}</p>
                                <p class="text-xs text-gray-400 mt-1">Pay {{ formatCurrency(topUpBreakdown.total) }} including fee</p>
                            </div>

                            <div class="flex items-center justify-center rounded-2xl border-2 border-dashed border-gray-200 bg-gray-50 p-6">
                                <img
                                    :src="gcashQrUrl"
                                    :alt="`${selectedTopUpChannel?.name} QR Code`"
                                    class="max-w-[180px] h-auto"
                                />
                            </div>

                            <div class="rounded-xl bg-amber-50 p-3">
                                <p class="text-xs text-amber-700 text-center leading-relaxed">
                                    1. Open <strong>{{ selectedTopUpChannel?.name }}</strong> app<br />
                                    2. Scan QR &amp; pay <strong>{{ formatCurrency(topUpBreakdown.total) }}</strong><br />
                                    3. Screenshot receipt &amp; upload below
                                </p>
                            </div>

                            <!-- Receipt Upload -->
                            <div v-if="!topUpReceiptPreview" class="flex flex-col items-center gap-2 rounded-xl border-2 border-dashed border-gray-200 bg-gray-50 p-4">
                                <label class="flex cursor-pointer flex-col items-center gap-1">
                                    <ImagePlus class="h-6 w-6 text-gray-300" />
                                    <p class="text-xs font-medium text-gray-500">Upload receipt screenshot</p>
                                    <input
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        class="hidden"
                                        @change="handleTopUpReceiptSelected"
                                    />
                                </label>
                            </div>
                            <div v-else class="relative rounded-xl bg-gray-50 p-2">
                                <button
                                    type="button"
                                    class="absolute -right-1 -top-1 flex h-5 w-5 items-center justify-center rounded-full bg-red-500 text-white"
                                    @click="topUpClearReceipt"
                                >
                                    <X class="h-3 w-3" />
                                </button>
                                <img :src="topUpReceiptPreview" alt="Receipt" class="max-h-32 w-full rounded-lg object-contain" />
                            </div>

                            <button
                                type="button"
                                class="w-full rounded-2xl py-4 text-base font-semibold text-white bg-[#10B981] shadow-[0_4px_16px_rgba(16,185,129,0.3)] hover:bg-[#059669] active:scale-[0.98] disabled:opacity-50 transition-all duration-300"
                                :disabled="topUpPendingProcessing || !topUpReceiptFile"
                                @click="handleTopUpPaid"
                            >
                                <span v-if="topUpPendingProcessing" class="inline-flex items-center gap-2">
                                    <Loader2 class="h-5 w-5 animate-spin" />
                                    Submitting...
                                </span>
                                <span v-else>Submit</span>
                            </button>
                        </div>

                        <!-- Pending Approval -->
                        <div v-else-if="topUpStep === 'pending'" class="flex flex-col items-center py-6">
                            <div class="mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-amber-50">
                                <Clock class="h-10 w-10 text-amber-500" />
                            </div>
                            <div class="text-center">
                                <p class="text-lg font-bold text-[#1C1C1E]">Pending Approval</p>
                                <p class="mt-1 text-sm text-gray-400">Admin will verify and credit your wallet</p>
                            </div>

                            <div class="mt-5 w-full rounded-2xl bg-[#F2F2F7] p-5">
                                <div class="space-y-3">
                                    <div class="flex items-center justify-between">
                                        <span class="text-sm text-gray-500">Amount</span>
                                        <span class="text-lg font-bold text-[#10B981]">{{ formatCurrency(topUpBreakdown.credited) }}</span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-sm text-gray-500">Channel</span>
                                        <span class="text-sm font-semibold text-[#1C1C1E]">{{ selectedTopUpChannel?.name }}</span>
                                    </div>
                                    <div class="border-t border-gray-200 pt-3">
                                        <div class="flex items-center justify-between">
                                            <span class="text-sm text-gray-500">Reference Number</span>
                                            <span class="font-mono text-xs font-bold text-[#1C1C1E]">{{ topUpPendingRef }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button
                                type="button"
                                class="mt-6 w-full rounded-2xl bg-[#10B981] py-4 text-base font-semibold text-white shadow-[0_4px_16px_rgba(16,185,129,0.3)] transition-all duration-200 hover:bg-[#059669] active:scale-[0.98]"
                                @click="closeTopUpSheet"
                            >
                                Done
                            </button>
                        </div>

                        <!-- Amount + Channel form -->
                        <div v-else class="space-y-4">
                            <div>
                                <p class="mb-2 text-sm font-semibold text-[#1C1C1E]">Amount to Top Up</p>
                                <div class="relative">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-lg font-bold text-gray-300">₱</span>
                                    <input
                                        type="text"
                                        inputmode="decimal"
                                        placeholder="0.00"
                                        :value="topUpAmount"
                                        class="w-full rounded-xl border-2 border-gray-100 bg-[#F2F2F7] py-4 pl-8 pr-4 text-left text-2xl font-bold text-[#1C1C1E] transition-colors focus:border-[#10B981] focus:outline-none"
                                        @input="handleTopUpAmountInput"
                                    />
                                </div>
                            </div>

                            <div
                                v-if="topUpBreakdown.total > 0"
                                class="rounded-2xl bg-[#F2F2F7] p-4"
                            >
                                <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-400">Fee Breakdown</p>
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="text-sm text-gray-500">Total Sent</span>
                                        <span class="text-sm font-semibold text-[#1C1C1E]">{{ formatCurrency(topUpBreakdown.total) }}</span>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <span class="text-sm text-gray-500">Fee (2%)</span>
                                        <span class="text-sm font-semibold text-red-500">-{{ formatCurrency(topUpBreakdown.fee) }}</span>
                                    </div>
                                    <div class="border-t border-gray-200 pt-2">
                                        <div class="flex items-center justify-between">
                                            <span class="text-sm font-medium text-gray-600">Credited</span>
                                            <span class="text-lg font-bold text-[#10B981]">{{ formatCurrency(topUpBreakdown.credited) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <p class="mb-2 text-sm font-semibold text-[#1C1C1E]">Select Channel</p>
                                <ChannelSelector
                                    :channels="channels"
                                    :selected="selectedTopUpChannel"
                                    @select="(ch: Channel) => selectedTopUpChannel = ch"
                                />
                            </div>

                            <p v-if="topUpBreakdown.total > 0" class="text-xs text-gray-400">
                                Balance after top up: {{ formatCurrency(state.balance + topUpBreakdown.credited) }}
                            </p>

                            <button
                                type="button"
                                class="w-full rounded-2xl py-4 text-base font-semibold text-white transition-all duration-300 ease-[cubic-bezier(0.25,1,0.5,1)]"
                                :class="[
                                    isTopUpValid
                                        ? 'bg-[#10B981] shadow-[0_4px_16px_rgba(16,185,129,0.3)] hover:bg-[#059669] active:scale-[0.98]'
                                        : 'bg-gray-200 text-gray-400 cursor-not-allowed',
                                ]"
                                :disabled="!isTopUpValid"
                                @click="handleTopUpShowQr"
                            >
                                Next
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>

    <!-- Cash Out Bottom Sheet -->
    <Teleport to="body">
        <Transition
            enter-active-class="transition-all duration-300 ease-[cubic-bezier(0.25,1,0.5,1)]"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-all duration-200 ease-[cubic-bezier(0.25,1,0.5,1)]"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="showCashOutSheet"
                class="fixed inset-0 z-[100] flex items-end justify-center bg-black/40 backdrop-blur-sm"
                @click.self="closeCashOutSheet"
            >
                <Transition
                    enter-active-class="transition-all duration-300 ease-[cubic-bezier(0.25,1,0.5,1)]"
                    enter-from-class="translate-y-full"
                    enter-to-class="translate-y-0"
                    leave-active-class="transition-all duration-200 ease-[cubic-bezier(0.25,1,0.5,1)]"
                    leave-from-class="translate-y-0"
                    leave-to-class="translate-y-full"
                >
                    <div
                        v-if="showCashOutSheet"
                        class="w-full max-h-[85vh] overflow-y-auto rounded-t-[28px] bg-white px-6 pt-4 pb-8 shadow-[0_-8px_32px_rgba(0,0,0,0.12)] sm:max-w-[480px]"
                    >
                        <div class="mx-auto mb-4 h-1 w-10 rounded-full bg-gray-200" />

                        <div class="mb-5 flex items-center justify-between">
                            <h3 class="text-lg font-bold text-[#1C1C1E]">Cash Out</h3>
                            <button
                                type="button"
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 transition-colors hover:bg-gray-200"
                                @click="closeCashOutSheet"
                            >
                                <X class="h-4 w-4 text-gray-500" />
                            </button>
                        </div>

                        <!-- Success -->
                        <div v-if="cashOutSuccess" class="flex flex-col items-center gap-4 py-6">
                            <div class="flex h-16 w-16 items-center justify-center rounded-full bg-[#10B981]/10">
                                <CheckCircle class="h-10 w-10 text-[#10B981]" />
                            </div>
                            <div class="text-center">
                                <p class="text-lg font-bold text-[#1C1C1E]">Cash Out Successful</p>
                                <p class="mt-1 text-sm text-gray-400">
                                    {{ formatCurrency(parseFloat(cashOutAmount)) }} has been sent to your {{ selectedCashOutChannel?.name }}
                                </p>
                            </div>
                            <button
                                type="button"
                                class="mt-2 w-full rounded-2xl bg-[#10B981] py-4 text-base font-semibold text-white shadow-[0_4px_16px_rgba(16,185,129,0.3)] transition-all duration-200 hover:bg-[#059669] active:scale-[0.98]"
                                @click="closeCashOutSheet"
                            >
                                Done
                            </button>
                        </div>

                        <!-- Form -->
                        <div v-else class="space-y-4">
                            <div>
                                <p class="mb-2 text-sm font-semibold text-[#1C1C1E]">Amount</p>
                                <div class="relative">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-lg font-bold text-gray-300">₱</span>
                                    <input
                                        type="text"
                                        inputmode="decimal"
                                        :placeholder="`${cashoutMin.toLocaleString()} – ${cashoutMax.toLocaleString()}`"
                                        :value="cashOutAmount"
                                        class="w-full rounded-xl border-2 border-gray-100 bg-[#F2F2F7] py-4 pl-8 pr-4 text-left text-2xl font-bold text-[#1C1C1E] transition-colors focus:border-[#10B981] focus:outline-none"
                                        @input="handleCashOutAmountInput"
                                    />
                                </div>
                                <p class="mt-1.5 text-xs text-gray-400">
                                    Min ₱{{ cashoutMin.toLocaleString() }} · Max ₱{{ cashoutMax.toLocaleString() }} · Balance {{ formatCurrency(state.balance) }}
                                </p>
                            </div>

                            <div>
                                <p class="mb-2 text-sm font-semibold text-[#1C1C1E]">Send to</p>
                                <div class="space-y-2">
                                    <button
                                        v-for="channel in channels"
                                        :key="channel.id"
                                        type="button"
                                        class="flex w-full items-center gap-3 rounded-xl border-2 p-3 transition-all duration-200"
                                        :class="[
                                            selectedCashOutChannel?.id === channel.id
                                                ? 'border-[#10B981] bg-[#10B981]/5'
                                                : 'border-gray-100 bg-white hover:border-gray-200',
                                        ]"
                                        @click="selectedCashOutChannel = channel"
                                    >
                                        <div
                                            class="flex h-10 w-10 items-center justify-center rounded-xl text-sm font-bold text-white"
                                            :style="{ background: channel.gradient }"
                                        >
                                            {{ channel.icon }}
                                        </div>
                                        <div class="text-left">
                                            <p class="text-sm font-semibold text-[#1C1C1E]">{{ channel.name }}</p>
                                            <p class="text-[10px] text-gray-400">Instant transfer</p>
                                        </div>
                                        <div
                                            v-if="selectedCashOutChannel?.id === channel.id"
                                            class="ml-auto"
                                        >
                                            <CheckCircle class="h-5 w-5 text-[#10B981]" />
                                        </div>
                                    </button>
                                </div>
                            </div>

                            <p v-if="cashOutError" class="rounded-xl bg-red-50 p-3 text-center text-sm text-red-500">
                                {{ cashOutError }}
                            </p>

                            <button
                                type="button"
                                class="w-full rounded-2xl py-4 text-base font-semibold text-white transition-all duration-300 ease-[cubic-bezier(0.25,1,0.5,1)]"
                                :class="[
                                    isCashOutValid && !cashOutProcessing
                                        ? 'bg-[#10B981] shadow-[0_4px_16px_rgba(16,185,129,0.3)] hover:bg-[#059669] active:scale-[0.98]'
                                        : 'bg-gray-200 text-gray-400 cursor-not-allowed',
                                ]"
                                :disabled="!isCashOutValid || cashOutProcessing"
                                @click="handleCashOut"
                            >
                                <span v-if="cashOutProcessing" class="inline-flex items-center gap-2">
                                    <svg class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                                    </svg>
                                    Processing...
                                </span>
                                <span v-else>Confirm Cash Out</span>
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>
