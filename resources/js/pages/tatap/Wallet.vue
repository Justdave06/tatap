<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ArrowDownToLine, ArrowRight, PlusCircle, ScanLine, X } from '@lucide/vue';
import QrcodeVue from 'qrcode.vue';
import { ref } from 'vue';
import TransactionItem from '@/components/tatap/TransactionItem.vue';
import WalletCard from '@/components/tatap/WalletCard.vue';
import { useTatap } from '@/composables/useTatap';

const { getRecentTransactions, getQrPayload, userId } = useTatap();

const recentTransactions = getRecentTransactions(5);
const showReceiveSheet = ref(false);

const qrValue = getQrPayload();
</script>

<template>
    <Head title="Tatap Wallet" />

    <div class="space-y-5 px-5 pt-4">
        <WalletCard />

        <div class="grid grid-cols-2 gap-3">
            <button
                type="button"
                class="group flex items-center gap-3 rounded-2xl bg-[#10B981] p-4 text-white shadow-[0_4px_16px_rgba(16,185,129,0.25)] transition-all duration-300 hover:bg-[#059669] active:scale-[0.98]"
                @click="router.visit('/tatap/scan', { preserveState: true })"
            >
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15">
                    <ScanLine class="h-5 w-5" />
                </div>
                <div class="text-left">
                    <p class="text-sm font-semibold">Scan to Receive</p>
                    <p class="text-[10px] text-white/60">Scan customer's QR</p>
                </div>
            </button>

            <button
                type="button"
                class="group flex items-center gap-3 rounded-2xl bg-[#F2F2F7] p-4 transition-all duration-300 hover:bg-gray-200 active:scale-[0.98]"
                @click="router.visit('/tatap/top-up', { preserveState: true })"
            >
                <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#34D399]/10">
                    <PlusCircle class="h-5 w-5 text-[#34D399]" />
                </div>
                <div class="text-left">
                    <p class="text-sm font-semibold text-[#1C1C1E]">Top Up</p>
                    <p class="text-[10px] text-gray-400">Add funds</p>
                </div>
            </button>
        </div>

        <button
            type="button"
            class="group flex w-full items-center gap-3 rounded-2xl bg-[#F2F2F7] p-4 transition-all duration-300 hover:bg-gray-200 active:scale-[0.98]"
            @click="showReceiveSheet = true"
        >
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#10B981]/10">
                <ArrowDownToLine class="h-5 w-5 text-[#10B981]" />
            </div>
            <div class="text-left">
                <p class="text-sm font-semibold text-[#1C1C1E]">Show QR Code</p>
                <p class="text-[10px] text-gray-400">Let the merchant scan you</p>
            </div>
        </button>

        <div class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-[#1C1C1E]">Recent Activity</h2>
                <button
                    type="button"
                    class="flex items-center gap-1 text-xs font-medium text-[#10B981] transition-colors hover:text-[#059669]"
                    @click="router.visit('/tatap/history', { preserveState: true })"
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

    <!-- Receive QR Modal -->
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
                        class="w-full max-w-[480px] rounded-t-[28px] bg-white px-6 pt-4 pb-8 shadow-[0_-8px_32px_rgba(0,0,0,0.12)]"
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
                                <p class="text-sm font-semibold text-[#1C1C1E]">
                                    Your Tatap ID
                                </p>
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
</template>
