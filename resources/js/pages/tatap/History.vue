<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import TransactionItem from '@/components/tatap/TransactionItem.vue';
import WalletCard from '@/components/tatap/WalletCard.vue';
import { useTatap } from '@/composables/useTatap';

const { getAllTransactions } = useTatap();

const allTransactions = getAllTransactions();
</script>

<template>
    <Head title="Transaction History" />

    <div class="px-5 pt-4">
        <div class="mb-4 flex items-center gap-3">
            <button
                type="button"
                class="flex h-10 w-10 items-center justify-center rounded-xl bg-gray-100 transition-colors hover:bg-gray-200"
                @click="router.visit('/tatap', { preserveState: true })"
            >
                <ArrowLeft class="h-5 w-5 text-[#1C1C1E]" />
            </button>
            <div>
                <h1 class="text-lg font-bold text-[#1C1C1E]">Transaction History</h1>
                <p class="text-xs text-gray-400">All your Tatap transactions</p>
            </div>
        </div>

        <div class="mb-5">
            <WalletCard />
        </div>

        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-gray-400">
                All Transactions
            </h2>
            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-500">
                {{ allTransactions.length }} total
            </span>
        </div>

        <div v-if="allTransactions.length > 0" class="space-y-2 pb-6">
            <TransactionItem
                v-for="tx in allTransactions"
                :key="tx.id"
                :transaction="tx"
            />
        </div>

        <div v-else class="flex flex-col items-center gap-3 rounded-2xl bg-[#F2F2F7] py-12">
            <svg class="h-16 w-16 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
            </svg>
            <div class="text-center">
                <p class="text-sm font-medium text-gray-500">No transactions yet</p>
                <p class="mt-1 text-xs text-gray-400">
                    Top up your wallet or make a payment to get started
                </p>
            </div>
        </div>
    </div>
</template>
