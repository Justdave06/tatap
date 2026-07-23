<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft, CreditCard, ImagePlus, Loader2, Phone, MapPin, User, CheckCircle, X,
    Smartphone, Landmark, Wallet, Store, Truck,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import { useTatap } from '@/composables/useTatap';

const CARD_PRICE = 350;

const { formatCurrency, userId, initWallet } = useTatap();
const basePath = '/tatap';
const page = usePage<{ user: { name: string; id: string; balance: number }; gcash_qr_url: string; gotyme_qr_url: string; maya_qr_url: string }>();
const gcashQrUrl = page.props.gcash_qr_url;
const gotymeQrUrl = page.props.gotyme_qr_url;
const mayaQrUrl = page.props.maya_qr_url;
const userData = page.props.user;

if (userData?.id) initWallet(userData);

type Step = 'delivery' | 'details' | 'method' | 'payment' | 'done';
const step = ref<Step>('delivery');
const submitting = ref(false);

type DeliveryMethod = 'ship' | 'pickup';
const deliveryMethod = ref<DeliveryMethod | null>(null);

const fullName = ref(userData?.name || '');
const shippingAddress = ref('');
const phone = ref(userData?.id || '');

const receiptFile = ref<File | null>(null);
const receiptPreview = ref<string | null>(null);

type PaymentMethod = 'gcash' | 'gotyme' | 'maya' | 'tatap_wallet';
const selectedMethod = ref<PaymentMethod | null>(null);

interface PaymentOption {
    key: PaymentMethod;
    label: string;
    description: string;
    icon: typeof Smartphone;
}

const paymentOptions: PaymentOption[] = [
    { key: 'gcash', label: 'GCash', description: 'Pay via GCash QR', icon: Smartphone },
    { key: 'gotyme', label: 'GoTyme', description: 'Pay via GoTyme QR', icon: Landmark },
    { key: 'maya', label: 'Maya', description: 'Pay via Maya QR', icon: Smartphone },
    { key: 'tatap_wallet', label: 'My Tatap Wallet', description: 'Deduct ₱350 from wallet balance', icon: Wallet },
];

const canProceedFromDetails = computed(() => fullName.value.trim() && shippingAddress.value.trim() && phone.value.trim());

const isExternalPayment = computed(() => selectedMethod.value && selectedMethod.value !== 'tatap_wallet');

const balanceAfterDeduction = computed(() => {
    if (!userData) return 0;
    return userData.balance - CARD_PRICE;
});

const csrfToken = computed(() => (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '');

function selectMethod(method: PaymentMethod) {
    selectedMethod.value = method;
    step.value = 'payment';
}

function handleReceiptSelected(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file) return;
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

async function handleSubmitOrder() {
    if (submitting.value) return;
    submitting.value = true;

    const formData = new FormData();
    formData.append('full_name', fullName.value);
    formData.append('shipping_address', shippingAddress.value);
    formData.append('phone', phone.value);
    formData.append('payment_method', selectedMethod.value || 'gcash');
    if (receiptFile.value) {
        formData.append('receipt', receiptFile.value);
    }

    try {
        const res = await fetch('/tatap/order-card', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken.value,
            },
            body: formData,
        });
        const data = await res.json();
        if (!res.ok) {
            toast.error(data.error || 'Order failed');
            submitting.value = false;
            return;
        }
        toast.success(data.message, { duration: 4000 });
        step.value = 'done';
    } catch {
        toast.error('Network error. Please try again.');
    }
    submitting.value = false;
}

async function submitPickupOrder() {
    if (submitting.value) return;
    submitting.value = true;

    const formData = new FormData();
    formData.append('full_name', fullName.value);
    formData.append('shipping_address', 'Pickup at store');
    formData.append('phone', phone.value);
    formData.append('payment_method', 'pickup_store');

    try {
        const res = await fetch('/tatap/order-card', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken.value,
            },
            body: formData,
        });
        const data = await res.json();
        if (!res.ok) {
            toast.error(data.error || 'Order failed');
            submitting.value = false;
            return;
        }
        toast.success(data.message, { duration: 4000 });
        step.value = 'done';
    } catch {
        toast.error('Network error. Please try again.');
    }
    submitting.value = false;
}

function goBack() {
    if (step.value === 'delivery') {
        router.visit(basePath, { preserveState: true });
        return;
    }
    if (step.value === 'details') {
        step.value = 'delivery';
        return;
    }
    if (step.value === 'method') {
        deliveryMethod.value === 'pickup' ? (step.value = 'delivery') : (step.value = 'details');
        return;
    }
    if (step.value === 'payment') {
        selectedMethod.value = null;
        clearReceipt();
        step.value = 'method';
        return;
    }
    if (step.value === 'done') {
        selectedMethod.value = null;
        deliveryMethod.value = null;
        step.value = 'delivery';
        return;
    }
}
</script>

<template>
    <Head title="Order a Card" />

    <div class="px-5 pt-4">
        <button
            type="button"
            class="mb-4 flex items-center gap-2 text-sm font-medium text-gray-400 transition-colors hover:text-[#1C1C1E]"
            @click="goBack"
        >
            <ArrowLeft class="h-4 w-4" /> Back
        </button>

        <!-- Step 1: Delivery Method -->
        <div v-if="step === 'delivery'" class="space-y-4">
            <div class="text-center">
                <h2 class="text-lg font-bold text-[#1C1C1E]">How do you want your card?</h2>
                <p class="mt-1 text-sm text-gray-400">Choose how to receive your Tatap Card</p>
            </div>

            <div class="space-y-3">
                <button
                    type="button"
                    class="flex w-full items-center gap-4 rounded-2xl border-2 border-gray-100 bg-white p-5 text-left transition-all hover:border-[#10B981]/30 active:scale-[0.99]"
                    @click="deliveryMethod = 'ship'; step = 'details'"
                >
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#10B981]/10">
                        <Truck class="h-6 w-6 text-[#10B981]" />
                    </div>
                    <div>
                        <p class="font-semibold text-[#1C1C1E]">Send me a card</p>
                        <p class="text-xs text-gray-400">Deliver to my shipping address</p>
                    </div>
                </button>
                <button
                    type="button"
                    class="flex w-full items-center gap-4 rounded-2xl border-2 border-gray-100 bg-white p-5 text-left transition-all hover:border-[#10B981]/30 active:scale-[0.99]"
                    @click="deliveryMethod = 'pickup'; step = 'method'"
                >
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#10B981]/10">
                        <Store class="h-6 w-6 text-[#10B981]" />
                    </div>
                    <div>
                        <p class="font-semibold text-[#1C1C1E]">Buy in-store</p>
                        <p class="text-xs text-gray-400">Pick up at a Tatap partner store</p>
                    </div>
                </button>
            </div>
        </div>

        <!-- Step 2: Personal Details -->
        <div v-if="step === 'details'" class="space-y-4">
            <div class="text-center">
                <h2 class="text-lg font-bold text-[#1C1C1E]">Shipping Details</h2>
                <p class="mt-1 text-sm text-gray-400">Who should we send the card to?</p>
            </div>

            <div class="tatap-field">
                <label>Full name</label>
                <div class="tatap-input-wrap">
                    <span class="tatap-leading"><User :size="18" /></span>
                    <input v-model="fullName" type="text" placeholder="Juan Dela Cruz" autocomplete="name" />
                </div>
            </div>

            <div class="tatap-field">
                <label>Shipping address</label>
                <div class="tatap-input-wrap">
                    <span class="tatap-leading"><MapPin :size="18" /></span>
                    <input v-model="shippingAddress" type="text" placeholder="123 Rizal St, Brgy. San Jose, Manila" autocomplete="street-address" />
                </div>
            </div>

            <div class="tatap-field">
                <label>Phone number</label>
                <div class="tatap-input-wrap">
                    <span class="tatap-leading"><Phone :size="18" /></span>
                    <input v-model="phone" type="tel" placeholder="+63 9XX XXX XXXX" autocomplete="tel" />
                </div>
            </div>

            <button type="button" class="tatap-button" :disabled="!canProceedFromDetails" @click="step = 'method'">
                Next
            </button>
        </div>

        <!-- Step 3: Payment Method -->
        <div v-else-if="step === 'method'" class="space-y-4">
            <div class="text-center">
                <h2 class="text-lg font-bold text-[#1C1C1E]">{{ deliveryMethod === 'pickup' ? 'Pay at Store' : 'Payment Method' }}</h2>
                <p class="mt-1 text-sm text-gray-400">{{ deliveryMethod === 'pickup' ? 'Pay when you pick up your card at the store' : 'Choose how to pay for your card' }}</p>
            </div>

            <template v-if="deliveryMethod === 'pickup'">
                <div class="rounded-2xl border border-gray-100 bg-white p-5 space-y-3">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-400">Card fee</span>
                        <span class="font-bold text-[#1C1C1E]">{{ formatCurrency(CARD_PRICE) }}</span>
                    </div>
                    <div class="rounded-xl bg-blue-50 p-3">
                        <p class="text-xs text-blue-700 text-center leading-relaxed">
                            Pay <strong>{{ formatCurrency(CARD_PRICE) }}</strong> when you pick up at the store.
                            No online payment needed.
                        </p>
                    </div>
                </div>
                <button type="button" class="tatap-button" :disabled="submitting" @click="submitPickupOrder">
                    <span v-if="submitting" class="inline-flex items-center gap-2">
                        <Loader2 class="h-4 w-4 animate-spin" /> Submitting...
                    </span>
                    <span v-else>Submit Order</span>
                </button>
            </template>
            <template v-else>
                <div class="space-y-3">
                    <button
                        v-for="opt in paymentOptions"
                        :key="opt.key"
                        type="button"
                        class="flex w-full items-center gap-4 rounded-2xl border-2 border-gray-100 bg-white p-5 text-left transition-all hover:border-[#10B981]/30 active:scale-[0.99]"
                        @click="selectMethod(opt.key)"
                    >
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#10B981]/10">
                            <component :is="opt.icon" class="h-6 w-6 text-[#10B981]" />
                        </div>
                        <div>
                            <p class="font-semibold text-[#1C1C1E]">{{ opt.label }}</p>
                            <p class="text-xs text-gray-400">{{ opt.description }}</p>
                        </div>
                    </button>
                </div>
            </template>
        </div>

        <!-- Step 3: Payment -->
        <div v-else-if="step === 'payment'" class="space-y-4">
            <!-- External payment (GCash / GoTyme / Maya) -->
            <template v-if="isExternalPayment">
                <div class="text-center">
                    <h2 class="text-lg font-bold text-[#1C1C1E]">Pay ₱{{ CARD_PRICE }}</h2>
                    <p class="mt-1 text-sm text-gray-400">
                        Scan the QR to pay via <strong>{{ selectedMethod?.toUpperCase() }}</strong> and upload your receipt
                    </p>
                </div>

                <div class="flex items-center justify-center rounded-2xl border-2 border-dashed border-gray-200 bg-gray-50 p-6">
                    <img :src="selectedMethod === 'gotyme' ? gotymeQrUrl : selectedMethod === 'maya' ? mayaQrUrl : gcashQrUrl" alt="Payment QR" class="max-w-[180px] h-auto" />
                </div>

                <div class="rounded-xl bg-amber-50 p-3">
                    <p class="text-xs text-amber-700 text-center leading-relaxed">
                        1. Open <strong>{{ selectedMethod?.toUpperCase() }}</strong> app<br />
                        2. Scan QR &amp; pay <strong>₱{{ CARD_PRICE }}</strong><br />
                        3. Screenshot receipt &amp; upload below
                    </p>
                </div>

                <div v-if="!receiptPreview" class="flex flex-col items-center gap-2 rounded-xl border-2 border-dashed border-gray-200 bg-gray-50 p-4">
                    <label class="flex cursor-pointer flex-col items-center gap-1">
                        <ImagePlus class="h-6 w-6 text-gray-300" />
                        <p class="text-xs font-medium text-gray-500">Upload receipt screenshot</p>
                        <input type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="handleReceiptSelected" />
                    </label>
                </div>
                <div v-else class="relative rounded-xl bg-gray-50 p-2">
                    <button type="button" class="absolute -right-1 -top-1 flex h-5 w-5 items-center justify-center rounded-full bg-red-500 text-white" @click="clearReceipt"><X class="h-3 w-3" /></button>
                    <img :src="receiptPreview" alt="Receipt" class="max-h-32 w-full rounded-lg object-contain" />
                </div>

                <button type="button" class="tatap-button" :disabled="!receiptFile || submitting" @click="handleSubmitOrder">
                    <span v-if="submitting" class="inline-flex items-center gap-2">
                        <Loader2 class="h-4 w-4 animate-spin" /> Submitting...
                    </span>
                    <span v-else>Done</span>
                </button>
            </template>

            <!-- Tatap Wallet payment -->
            <template v-else>
                <div class="text-center">
                    <h2 class="text-lg font-bold text-[#1C1C1E]">Pay with Tatap Wallet</h2>
                    <p class="mt-1 text-sm text-gray-400">Confirm payment to order your card</p>
                </div>

                <div class="rounded-2xl border border-gray-100 bg-white p-5 space-y-3">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-400">Current balance</span>
                        <span class="font-semibold text-[#1C1C1E]">{{ formatCurrency(userData?.balance ?? 0) }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-400">Card fee</span>
                        <span class="font-semibold text-red-500">-{{ formatCurrency(CARD_PRICE) }}</span>
                    </div>
                    <hr class="border-gray-100" />
                    <div class="flex justify-between text-sm">
                        <span class="font-medium text-gray-600">Balance after</span>
                        <span class="font-bold text-[#1C1C1E]">{{ formatCurrency(balanceAfterDeduction) }}</span>
                    </div>
                </div>

                <div v-if="(userData?.balance ?? 0) < CARD_PRICE" class="rounded-xl bg-red-50 p-3">
                    <p class="text-xs text-red-600 text-center">Insufficient balance. Please top up first.</p>
                </div>

                <button
                    type="button"
                    class="tatap-button"
                    :disabled="(userData?.balance ?? 0) < CARD_PRICE || submitting"
                    @click="handleSubmitOrder"
                >
                    <span v-if="submitting" class="inline-flex items-center gap-2">
                        <Loader2 class="h-4 w-4 animate-spin" /> Processing...
                    </span>
                    <span v-else>Pay ₱{{ CARD_PRICE }}</span>
                </button>
            </template>
        </div>

        <!-- Step 4: Done -->
        <div v-else-if="step === 'done'" class="flex flex-col items-center py-10 px-4">
            <div class="mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50">
                <CheckCircle class="h-10 w-10 text-emerald-500" />
            </div>
            <p class="text-lg font-bold text-[#1C1C1E]">Order Submitted</p>
            <p class="mt-2 text-sm text-gray-500 text-center leading-relaxed">
                Thank you for ordering Tatap Card <strong>₱{{ CARD_PRICE }}</strong>.<br />
                Check the status of your card
                <button type="button" class="text-[#10B981] font-semibold underline" @click="router.visit('/tatap/my-orders', { preserveState: true })">here</button>.
            </p>
            <button type="button" class="mt-6 tatap-button" @click="router.visit(basePath, { preserveState: true })">
                Back to Wallet
            </button>
        </div>
    </div>
</template>
