import { reactive, computed } from 'vue';
import type { Transaction, TopUpBreakdown, Channel } from '@/types/tatap';

const MOCK_QR_PAYLOAD = {
    customer_id: 'TTP-4091',
    secure_token: 'tok_xyz',
};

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

let txCounter = 0;

function generateId(prefix: string): string {
    return `${prefix}-${Date.now()}-${++txCounter}`;
}

function generateRefNumber(channelId: string): string {
    const channelPrefix = channelId.toUpperCase();
    const date = new Date();
    const datePart = `${date.getFullYear()}${String(date.getMonth() + 1).padStart(2, '0')}${String(date.getDate()).padStart(2, '0')}`;
    const seq = String(Math.floor(Math.random() * 9000) + 1000);

    return `${channelPrefix}-${datePart}-${seq}`;
}

function validateRefNumber(ref: string): boolean {
    return /^[A-Z]+-\d{8}-\d{4}$/.test(ref);
}

const state = reactive<TatapState>({
    balance: 0,
    transactions: [],
    userProfile: {
        name: 'Dave',
        id: 'TTP-4091',
    },
});

function formatCurrency(n: number): string {
    return `₱${n.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function processPayment(amount: number, referenceNumber: string): { success: boolean; message: string } {
    if (amount <= 0) {
        return { success: false, message: 'Amount must be greater than ₱0.00' };
    }

    if (amount > state.balance) {
        return { success: false, message: 'Insufficient balance' };
    }

    const cleaned = referenceNumber.trim().toUpperCase();

    if (!cleaned) {
        return { success: false, message: 'Reference number is required' };
    }

    if (!validateRefNumber(cleaned)) {
        return { success: false, message: 'Invalid reference number format. Expected: GCASH-XXXXXXXX-XXXX' };
    }

    state.balance = Math.round((state.balance - amount) * 100) / 100;

    const transaction: Transaction = {
        id: generateId('txn'),
        type: 'sent',
        amount,
        description: `Paid via Tatap Scan`,
        date: new Date().toISOString(),
        status: 'completed',
        channel: cleaned,
    };

    state.transactions.unshift(transaction);

    return { success: true, message: `${formatCurrency(amount)} sent successfully` };
}

function calculateTopUpBreakdown(amount: number): TopUpBreakdown {
    const fee = Math.round(amount * 0.02 * 100) / 100;
    const credited = Math.round((amount - fee) * 100) / 100;

    return {
        total: amount,
        fee,
        credited,
    };
}

function completeTopUp(amount: number, channelId: string, channelName: string): { refNumber: string; credited: number } {
    const breakdown = calculateTopUpBreakdown(amount);
    const refNumber = generateRefNumber(channelId);

    state.balance = Math.round((state.balance + breakdown.credited) * 100) / 100;

    const transaction: Transaction = {
        id: generateId('txn'),
        type: 'received',
        amount: breakdown.credited,
        description: `Top-up via ${channelName}`,
        date: new Date().toISOString(),
        status: 'completed',
        channel: refNumber,
    };

    state.transactions.unshift(transaction);

    return { refNumber, credited: breakdown.credited };
}

function getRecentTransactions(limit = 5): Transaction[] {
    return state.transactions.slice(0, limit);
}

function getAllTransactions(): Transaction[] {
    return [...state.transactions];
}

function getQrPayload(): string {
    return JSON.stringify(MOCK_QR_PAYLOAD);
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
        processPayment,
        calculateTopUpBreakdown,
        completeTopUp,
        validateRefNumber,
        getRecentTransactions,
        getAllTransactions,
        getQrPayload,
    };
}
