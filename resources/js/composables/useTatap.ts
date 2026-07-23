import { reactive, computed } from 'vue';
import type { Transaction, TopUpBreakdown, Channel } from '@/types/tatap';

interface TatapState {
    balance: number;
    transactions: Transaction[];
    userProfile: {
        name: string;
        id: string;
    };
}

const channels: Channel[] = [
    {
        id: 'gcash',
        name: 'GCash Wallet',
        gradient: 'linear-gradient(135deg, #007DFE, #0056D2)',
        icon: 'G',
    },
    {
        id: 'maya',
        name: 'Maya Account',
        gradient: 'linear-gradient(135deg, #00C853, #009624)',
        icon: 'M',
    },
    {
        id: 'gotyme',
        name: 'GoTyme Bank',
        gradient: 'linear-gradient(135deg, #1A1A1A, #C9A84C)',
        icon: 'T',
    },
];

const state = reactive<TatapState>({
    balance: 0,
    transactions: [],
    userProfile: {
        name: 'Guest',
        id: '',
    },
});

function formatCurrency(n: number): string {
    return `₱${n.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function initWallet(userData: { name: string; id: string; balance: number }): void {
    state.userProfile.name = userData.name;
    state.userProfile.id = userData.id;
    state.balance = userData.balance;
}

async function fetchBalance(): Promise<void> {
    if (!state.userProfile.id) {
return;
}

    try {
        const res = await fetch(`/api/tatap/wallet/${state.userProfile.id}`);

        if (res.ok) {
            const data = await res.json();
            state.balance = data.balance;
        }
    } catch {
        // silent
    }
}

interface ProcessPaymentResult {
    success: boolean;
    message: string;
    merchantBalance?: number;
    customerBalance?: number;
    requiresPin?: boolean;
    reason?: string;
}

async function processPayment(
    customerTatapId: string,
    merchantTatapId: string,
    amount: number,
    pin?: string,
): Promise<ProcessPaymentResult> {
    if (amount <= 0) {
        return { success: false, message: 'Amount must be greater than ₱0.00' };
    }

    try {
        const csrfToken = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '';

        const body: Record<string, string | number> = {
            customer_tatap_id: customerTatapId,
            merchant_tatap_id: merchantTatapId,
            amount,
        };

        if (pin) {
            body.pin = pin;
        }

        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 15000);

        const res = await fetch('/api/tatap/pay', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify(body),
            signal: controller.signal,
        });

        clearTimeout(timeout);
        const data = await res.json();

        if (res.status === 428 && data.requires_pin) {
            return {
                success: false,
                message: 'PIN verification required',
                requiresPin: true,
                reason: data.reason,
            };
        }

        if (!res.ok) {
            return { success: false, message: data.error || 'Payment failed' };
        }

        state.balance = data.merchant_balance;

        state.transactions.unshift({
            id: `txn-${Date.now()}`,
            type: 'received',
            amount,
            description: 'Payment received from customer',
            date: new Date().toISOString(),
            status: 'completed',
            channel: data.reference,
        });

        return {
            success: true,
            message: `${formatCurrency(amount)} received successfully`,
            merchantBalance: data.merchant_balance,
            customerBalance: data.customer_balance,
        };
    } catch {
        return { success: false, message: 'Network error. Please try again.' };
    }
}

const CASHOUT_MIN = 1500;
const CASHOUT_MAX = 5000;

async function cashOut(amount: number, channelId: string, channelName: string): Promise<{ success: boolean; message: string }> {
    if (amount < CASHOUT_MIN) {
        return { success: false, message: `Minimum cash out amount is ₱${CASHOUT_MIN.toLocaleString()}` };
    }

    if (amount > CASHOUT_MAX) {
        return { success: false, message: `Maximum cash out amount is ₱${CASHOUT_MAX.toLocaleString()}` };
    }

    if (amount > state.balance) {
        return { success: false, message: 'Insufficient balance' };
    }

    try {
        const res = await fetch('/api/tatap/cash-out', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({
                tatap_id: state.userProfile.id,
                amount,
            }),
        });

        const data = await res.json();

        if (!res.ok) {
            return { success: false, message: data.error || 'Cash out failed' };
        }

        state.balance = data.balance;

        state.transactions.unshift({
            id: `txn-${Date.now()}`,
            type: 'cashout',
            amount,
            description: `Cash out via ${channelName}`,
            date: new Date().toISOString(),
            status: 'completed',
            channel: data.reference,
        });

        return { success: true, message: `${formatCurrency(amount)} cashed out successfully to ${channelName}` };
    } catch {
        return { success: false, message: 'Network error. Please try again.' };
    }
}

function calculateTopUpBreakdown(amount: number): TopUpBreakdown {
    const fee = Math.round(amount * 0.02 * 100) / 100;
    const credited = Math.round((amount - fee) * 100) / 100;

    return { total: amount, fee, credited };
}

async function requestTopUp(amount: number, channelId: string, channelName: string, receipt?: File): Promise<{ success: boolean; refNumber: string; message: string }> {
    const breakdown = calculateTopUpBreakdown(amount);

    try {
        const formData = new FormData();
        formData.append('tatap_id', state.userProfile.id);
        formData.append('amount', String(breakdown.credited));
        formData.append('channel', channelId);

        if (receipt) {
            formData.append('receipt', receipt);
        }

        const res = await fetch('/api/tatap/top-up', {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body: formData,
        });

        const data = await res.json();

        if (!res.ok) {
            return { success: false, refNumber: '', message: data.error || 'Top-up failed' };
        }

        state.transactions.unshift({
            id: `txn-${Date.now()}`,
            type: 'topup',
            amount: breakdown.credited,
            description: `Top-up via ${channelName}`,
            date: new Date().toISOString(),
            status: 'pending',
            channel: data.reference || data.id,
        });

        return { success: true, refNumber: data.reference || data.id, message: data.message || 'Cash-in request submitted for approval' };
    } catch {
        return { success: false, refNumber: '', message: 'Network error. Please try again.' };
    }
}

function getRecentTransactions(limit = 5): Transaction[] {
    return state.transactions.slice(0, limit);
}

function getAllTransactions(): Transaction[] {
    return [...state.transactions];
}

function getQrPayload(): string {
    return JSON.stringify({
        customer_id: state.userProfile.id,
        secure_token: 'tok_' + btoa(state.userProfile.id),
    });
}

function getMyTatapId(): string {
    return state.userProfile.id;
}

export function useTatap() {
    const userId = computed(() => state.userProfile.id);
    const userName = computed(() => state.userProfile.name);

    return {
        state,
        userId,
        userName,
        channels,
        formatCurrency,
        initWallet,
        fetchBalance,
        processPayment,
        receivePayment: processPayment,
        cashOut,
        cashoutMin: CASHOUT_MIN,
        cashoutMax: CASHOUT_MAX,
        calculateTopUpBreakdown,
        requestTopUp,
        getRecentTransactions,
        getAllTransactions,
        getQrPayload,
        getMyTatapId,
    };
}
