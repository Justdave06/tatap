export type TransactionType = 'sent' | 'received' | 'cashout' | 'topup';
export type TransactionStatus = 'completed' | 'pending';

export interface Transaction {
    id: string;
    type: TransactionType;
    amount: number;
    description: string;
    date: string;
    status: TransactionStatus;
    channel?: string;
}

export interface TopUpBreakdown {
    total: number;
    fee: number;
    credited: number;
}

export interface Channel {
    id: string;
    name: string;
    gradient: string;
    icon: string;
}

export interface ScanResult {
    customer_id: string;
    secure_token: string;
}

export interface UserProfile {
    name: string;
    id: string;
    balance: number;
}
