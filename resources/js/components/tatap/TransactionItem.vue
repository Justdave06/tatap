<script setup lang="ts">
import {
    ArrowUpRight,
    ArrowDownLeft,
    Banknote,
    Clock,
} from '@lucide/vue';
import { useTatap } from '@/composables/useTatap';
import type { Transaction } from '@/types/tatap';

defineProps<{
    transaction: Transaction;
}>();

const { formatCurrency } = useTatap();

function formatDate(dateStr: string): string {
    const date = new Date(dateStr);
    const now = new Date();
    const isToday = date.toDateString() === now.toDateString();
    const yesterday = new Date(now);
    yesterday.setDate(yesterday.getDate() - 1);
    const isYesterday = date.toDateString() === yesterday.toDateString();

    const time = date.toLocaleTimeString('en-PH', {
        hour: 'numeric',
        minute: '2-digit',
        hour12: true,
    });

    if (isToday) {
return `Today, ${time}`;
}

    if (isYesterday) {
return `Yesterday, ${time}`;
}

    return date.toLocaleDateString('en-PH', {
        month: 'short',
        day: 'numeric',
    }) + `, ${time}`;
}
</script>

<template>
    <div
        class="flex items-center gap-3 rounded-xl bg-white p-4 transition-colors duration-200 hover:bg-gray-50"
    >
        <div
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"
            :class="[
                transaction.type === 'received'
                    ? 'bg-emerald-50 text-emerald-500'
                    : transaction.type === 'topup'
                        ? 'bg-blue-50 text-blue-500'
                        : transaction.type === 'cashout'
                            ? 'bg-amber-50 text-amber-500'
                            : 'bg-red-50 text-red-500',
            ]"
        >
            <ArrowDownLeft
                v-if="transaction.type === 'received'"
                class="h-5 w-5"
            />
            <Banknote
                v-else-if="transaction.type === 'topup'"
                class="h-5 w-5"
            />
            <Banknote
                v-else-if="transaction.type === 'cashout'"
                class="h-5 w-5"
            />
            <ArrowUpRight v-else class="h-5 w-5" />
        </div>

        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold text-[#1C1C1E]">
                {{ transaction.description }}
            </p>
            <p class="mt-0.5 text-xs text-gray-400">
                {{ formatDate(transaction.date) }}
            </p>
        </div>

        <div class="text-right">
            <p
                class="text-sm font-bold"
                :class="[
                    transaction.type === 'received'
                        ? 'text-emerald-500'
                        : transaction.type === 'topup'
                            ? 'text-blue-500'
                            : transaction.type === 'cashout'
                                ? 'text-amber-500'
                                : 'text-[#1C1C1E]',
                ]"
            >
                {{ transaction.type === 'received' || transaction.type === 'topup' ? '+' : '-' }}{{ formatCurrency(transaction.amount) }}
            </p>
            <div class="mt-0.5 flex items-center justify-end gap-1">
                <div
                    v-if="transaction.status === 'pending'"
                    class="flex items-center gap-1"
                >
                    <Clock class="h-3 w-3 text-amber-500" />
                    <span class="text-[10px] font-medium text-amber-500">
                        Pending
                    </span>
                </div>
                <div v-else class="flex items-center gap-1">
                    <div class="h-1.5 w-1.5 rounded-full bg-emerald-400" />
                    <span class="text-[10px] font-medium text-gray-400">
                        Completed
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
