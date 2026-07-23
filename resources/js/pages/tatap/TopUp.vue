<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Clock, ImagePlus, Loader2, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import ChannelSelector from '@/components/tatap/ChannelSelector.vue';
import { useTatap } from '@/composables/useTatap';
import type { Channel } from '@/types/tatap';

const { channels, calculateTopUpBreakdown, requestTopUp, formatCurrency } = useTatap();
const basePath = '/tatap';
const page = usePage<{ gcash_qr_url: string }>();
const gcashQrUrl = page.props.gcash_qr_url;

type Step = 'amount' | 'qr' | 'pending';

const step = ref<Step>('amount');
const amountInput = ref('');
const selectedChannel = ref<Channel | null>(null);
const pendingRef = ref('');
const pendingProcessing = ref(false);
const receiptFile = ref<File | null>(null);
const receiptPreview = ref<string | null>(null);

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

function handleShowQr() {
    if (!isValid.value) {
return;
}

    step.value = 'qr';
}

function handleReceiptSelected(event: Event) {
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

    receiptFile.value = file;
    receiptPreview.value = URL.createObjectURL(file);
}

function clearReceipt() {
    receiptFile.value = null;
    receiptPreview.value = null;
}

async function handleSubmit() {
    if (!isValid.value || !selectedChannel.value || pendingProcessing.value) {
return;
}

    pendingProcessing.value = true;

    const num = parseFloat(amountInput.value);
    const channel = selectedChannel.value;
    const result = await requestTopUp(num, channel.id, channel.name, receiptFile.value ?? undefined);

    pendingProcessing.value = false;

    if (result.success) {
        pendingRef.value = result.refNumber;
        step.value = 'pending';
        toast.success(result.message, { duration: 4000 });
    } else {
        toast.error(result.message, { duration: 3000 });
    }
}

function handleDone() {
    router.visit(basePath, { preserveState: true });
}

function goBack() {
    if (step.value === 'qr') {
        clearReceipt();
        step.value = 'amount';
    } else {
        router.visit(basePath, { preserveState: true });
    }
}
</script>

<template>
    <Head title="Top Up" />

    <div class="px-5 pt-4">
        <div class="mb-6 flex items-center gap-3">
            <button
                type="button"
                class="flex h-10 w-10 items-center justify-center rounded-xl bg-gray-100 transition-colors hover:bg-gray-200"
                @click="goBack"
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
                        @keydown.enter="handleShowQr"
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
                        <span class="text-sm text-gray-500">Total Amount to Pay</span>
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
                @click="handleShowQr"
            >
                Next
            </button>
        </div>

        <!-- Step: QR Code + Receipt Upload -->
        <div v-if="step === 'qr'" class="space-y-5">
            <div class="rounded-2xl bg-white p-5 shadow-[0_2px_12px_rgba(0,0,0,0.06)] text-center">
                <p class="mb-4 text-sm font-semibold text-[#1C1C1E]">Pay via {{ selectedChannel?.name }}</p>

                <div class="mx-auto flex items-center justify-center rounded-2xl border-2 border-dashed border-gray-200 bg-gray-50 p-6">
                    <img
                        :src="gcashQrUrl"
                        :alt="`${selectedChannel?.name} QR Code`"
                        class="max-w-[220px] h-auto"
                    />
                </div>

                <div class="mt-4 space-y-1">
                    <p class="text-sm text-gray-500">Amount to Pay</p>
                    <p class="text-2xl font-bold text-[#10B981]">{{ formatCurrency(breakdown.total) }}</p>
                    <p class="text-xs text-gray-400">Includes {{ formatCurrency(breakdown.fee) }} processing fee</p>
                </div>
            </div>

            <div class="rounded-2xl bg-amber-50 p-4">
                <p class="text-xs text-amber-700 text-center leading-relaxed">
                    1. Open your <strong>{{ selectedChannel?.name }}</strong> app<br />
                    2. Scan the QR code above<br />
                    3. Pay <strong>{{ formatCurrency(breakdown.total) }}</strong><br />
                    4. Take a screenshot of your payment receipt<br />
                    5. Upload it below and click Submit
                </p>
            </div>

            <!-- Receipt Upload -->
            <div class="rounded-2xl bg-white p-5 shadow-[0_2px_12px_rgba(0,0,0,0.06)]">
                <p class="mb-3 text-sm font-semibold text-[#1C1C1E]">Upload Payment Receipt</p>

                <div v-if="!receiptPreview" class="flex flex-col items-center gap-3">
                    <label class="flex w-full cursor-pointer flex-col items-center gap-2 rounded-xl border-2 border-dashed border-gray-200 bg-gray-50 p-6 transition-colors hover:border-[#10B981] hover:bg-[#10B981]/5">
                        <ImagePlus class="h-8 w-8 text-gray-300" />
                        <div class="text-center">
                            <p class="text-sm font-medium text-gray-600">Tap to upload receipt</p>
                            <p class="mt-1 text-xs text-gray-400">JPG, PNG, or WEBP (max 5MB)</p>
                        </div>
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            class="hidden"
                            @change="handleReceiptSelected"
                        />
                    </label>
                </div>

                <div v-else class="relative">
                    <button
                        type="button"
                        class="absolute -right-2 -top-2 flex h-6 w-6 items-center justify-center rounded-full bg-red-500 text-white shadow transition-colors hover:bg-red-600"
                        @click="clearReceipt"
                    >
                        <X class="h-3 w-3" />
                    </button>
                    <img
                        :src="receiptPreview"
                        alt="Receipt preview"
                        class="max-h-48 w-full rounded-xl object-contain bg-gray-50 p-2"
                    />
                </div>
            </div>

            <button
                type="button"
                class="w-full rounded-2xl py-4 text-base font-semibold text-white transition-all duration-300 ease-[cubic-bezier(0.25,1,0.5,1)] bg-[#10B981] shadow-[0_4px_16px_rgba(16,185,129,0.3)] hover:bg-[#059669] active:scale-[0.98] disabled:opacity-50"
                :disabled="pendingProcessing || !receiptFile"
                @click="handleSubmit"
            >
                <span v-if="pendingProcessing" class="inline-flex items-center gap-2">
                    <Loader2 class="h-5 w-5 animate-spin" />
                    Submitting...
                </span>
                <span v-else>Submit</span>
            </button>
        </div>

        <!-- Step: Pending Approval -->
        <div v-if="step === 'pending'" class="flex flex-col items-center py-10">
            <div class="mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-amber-50">
                <Clock class="h-12 w-12 text-amber-500" />
            </div>

            <h2 class="text-xl font-bold text-[#1C1C1E]">Pending Approval</h2>
            <p class="mt-2 text-sm text-gray-400 text-center max-w-xs">
                Your cash-in request has been submitted. The admin will verify your payment receipt and credit your wallet.
            </p>

            <div class="mt-6 w-full rounded-2xl bg-[#F2F2F7] p-5">
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-500">Amount</span>
                        <span class="text-lg font-bold text-[#10B981]">{{ formatCurrency(breakdown.credited) }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-500">Channel</span>
                        <span class="text-sm font-semibold text-[#1C1C1E]">{{ selectedChannel?.name }}</span>
                    </div>
                    <div class="border-t border-gray-200 pt-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-gray-500">Receipt</span>
                            <span class="text-sm font-medium text-[#10B981]">Uploaded</span>
                        </div>
                    </div>
                </div>
            </div>

            <p class="mt-4 text-xs text-gray-400 text-center">
                You can check the status in your transaction history
            </p>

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
