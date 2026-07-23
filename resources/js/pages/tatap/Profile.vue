<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { CreditCard, LogOut, Shield, Package, Lock, Unlock, Ban, CheckCircle, Clock, X } from '@lucide/vue';
import { computed, ref, onMounted } from 'vue';
import TatapCard from '@/components/tatap/TatapCard.vue';
import { useTatap } from '@/composables/useTatap';

interface CardInfo {
    id: number;
    card_number: string;
    status: string;
    blocked_at: string | null;
    block_reason: string | null;
    disable_requested_at: string | null;
}

const { userId, userName, initWallet } = useTatap();
const showLogoutConfirm = ref(false);
const showLinkedAccounts = ref(false);
const page = usePage<{ user: { name: string; id: string; balance: number }; orderStatus: { hasPendingOrder: boolean; canOrder: boolean; cooldownDaysLeft: number; latestStatus: string | null }; card: CardInfo | null }>();
const orderStatus = computed(() => page.props.orderStatus);
const cardData = computed(() => page.props.card);
const processing = ref(false);

onMounted(() => {
    const userData = page.props.user;
    if (userData) {
        initWallet(userData);
    }
});

function logout() {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '/logout';
    const csrf = document.createElement('input');
    csrf.type = 'hidden';
    csrf.name = '_token';
    csrf.value = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '';
    form.appendChild(csrf);
    const method = document.createElement('input');
    method.type = 'hidden';
    method.name = '_method';
    method.value = 'POST';
    form.appendChild(method);
    document.body.appendChild(form);
    form.submit();
}

function goToOrderCard() {
    router.visit('/tatap/order-card');
}

const csrfToken = () => (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '';

async function apiCall(url: string, body?: object) {
    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
        body: body ? JSON.stringify(body) : undefined,
    });
    return await res.json();
}

async function handleLockCard() {
    if (!cardData.value || processing.value) return;
    processing.value = true;
    const data = await apiCall('/tatap/cards/block', { card_id: cardData.value.id, reason: 'Locked by owner' });
    if (data.success) {
        page.props.card!.status = 'blocked';
        page.props.card!.blocked_at = data.card.blocked_at;
        page.props.card!.block_reason = data.card.block_reason;
    } else { alert(data.error || 'Failed'); }
    processing.value = false;
}

async function handleUnlockCard() {
    if (!cardData.value || processing.value) return;
    processing.value = true;
    const data = await apiCall('/tatap/cards/activate', { card_id: cardData.value.id });
    if (data.success) {
        page.props.card!.status = 'active';
        page.props.card!.blocked_at = null;
        page.props.card!.block_reason = null;
    } else { alert(data.error || 'Failed'); }
    processing.value = false;
}

async function handleDisableCard() {
    if (!cardData.value || processing.value) return;
    processing.value = true;
    const data = await apiCall('/tatap/cards/disable', { card_id: cardData.value.id, reason: 'Requested by owner' });
    if (data.success) {
        page.props.card!.status = 'disable_requested';
        page.props.card!.disable_requested_at = data.card.disable_requested_at;
    } else { alert(data.error || 'Failed'); }
    processing.value = false;
}

function maskCard(num: string): string {
    if (num.length <= 4) return num;
    return '**** ' + num.slice(-4);
}

const channels = [
    { name: 'GCash', tag: 'Connected', color: 'text-blue-500', bg: 'bg-blue-50' },
    { name: 'Maya', tag: 'Connected', color: 'text-emerald-500', bg: 'bg-emerald-50' },
    { name: 'GoTyme Bank', tag: 'Connected', color: 'text-gray-700', bg: 'bg-gray-100' },
];

const statusConfig: Record<string, { label: string; class: string }> = {
    active: { label: 'Active', class: 'text-emerald-600 bg-emerald-50' },
    blocked: { label: 'Locked', class: 'text-amber-600 bg-amber-50' },
    disable_requested: { label: 'Disable Requested', class: 'text-blue-600 bg-blue-50' },
    disabled: { label: 'Disabled', class: 'text-red-600 bg-red-50' },
};
</script>

<template>
    <Head title="Profile" />

    <div class="flex flex-col items-center justify-start p-4">
        <div class="w-full max-w-md space-y-4">
            <!-- Profile Header -->
            <div class="flex items-center gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#10B981] to-[#34D399] text-xl font-bold text-white shadow-[0_4px_12px_rgba(16,185,129,0.3)]">
                    {{ userName.charAt(0) }}
                </div>
                <div class="min-w-0">
                    <p class="truncate text-base font-bold text-[#1C1C1E]">{{ userName }}</p>
                    <p class="font-mono text-sm font-medium text-[#10B981]">{{ userId }}</p>
                </div>
            </div>

            <!-- Card Title -->
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-[#6B6D82]">Your Tatap Card</h2>
                <span class="rounded-full bg-[#10B981]/10 px-3 py-1 text-[10px] font-semibold uppercase tracking-wider text-[#10B981]">
                    Preview
                </span>
            </div>

            <!-- Card Preview -->
            <TatapCard />

            <!-- Order a Card Button -->
            <button
                type="button"
                class="flex w-full items-center justify-center gap-2 rounded-xl py-3 text-sm font-semibold transition-all duration-200"
                :class="orderStatus?.canOrder
                    ? 'bg-[#10B981] text-white shadow-[0_4px_16px_rgba(16,185,129,0.3)] hover:bg-[#059669] active:scale-[0.98] cursor-pointer'
                    : 'bg-gray-200 text-gray-400 cursor-not-allowed'"
                :disabled="!orderStatus?.canOrder"
                @click="goToOrderCard"
            >
                <CreditCard class="h-4 w-4" />
                Order a Card
            </button>

            <!-- Menu Items -->
            <div class="space-y-2">
                <button
                    type="button"
                    class="flex w-full items-center gap-3 rounded-2xl bg-[#F2F2F7] p-4 transition-all duration-200 hover:bg-gray-200 active:scale-[0.98]"
                    @click="showLinkedAccounts = true"
                >
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#10B981]/10">
                        <CreditCard class="h-5 w-5 text-[#10B981]" />
                    </div>
                    <div class="min-w-0 text-left">
                        <p class="text-sm font-semibold text-[#1C1C1E]">Linked Accounts</p>
                        <p class="text-[10px] text-gray-400">Payment channels &amp; card management</p>
                    </div>
                </button>

                <button
                    type="button"
                    class="flex w-full items-center gap-3 rounded-2xl bg-[#F2F2F7] p-4 transition-all duration-200 hover:bg-gray-200 active:scale-[0.98]"
                >
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#10B981]/10">
                        <Shield class="h-5 w-5 text-[#10B981]" />
                    </div>
                    <div class="min-w-0 text-left">
                        <p class="text-sm font-semibold text-[#1C1C1E]">Security</p>
                        <p class="text-[10px] text-gray-400">PIN, 2FA, passkeys</p>
                    </div>
                </button>

                <button
                    type="button"
                    class="flex w-full items-center gap-3 rounded-2xl bg-[#F2F2F7] p-4 transition-all duration-200 hover:bg-gray-200 active:scale-[0.98]"
                    @click="router.visit('/tatap/my-orders', { preserveState: true })"
                >
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#10B981]/10">
                        <Package class="h-5 w-5 text-[#10B981]" />
                    </div>
                    <div class="min-w-0 text-left">
                        <p class="text-sm font-semibold text-[#1C1C1E]">My Orders</p>
                        <p class="text-[10px] text-gray-400">Track your card orders</p>
                    </div>
                </button>

                <button
                    type="button"
                    class="flex w-full items-center gap-3 rounded-2xl bg-[#FEE2E2]/60 p-4 transition-all duration-200 hover:bg-red-100 active:scale-[0.98]"
                    @click="showLogoutConfirm = true"
                >
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100">
                        <LogOut class="h-5 w-5 text-red-500" />
                    </div>
                    <div class="min-w-0 text-left">
                        <p class="text-sm font-semibold text-red-600">Log Out</p>
                        <p class="text-[10px] text-red-400">Sign out of your account</p>
                    </div>
                </button>
            </div>
        </div>
    </div>

    <!-- Logout Confirmation -->
    <Teleport to="body">
        <Transition
            enter-active-class="transition-all duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-all duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="showLogoutConfirm"
                class="fixed inset-0 z-[100] flex items-center justify-center bg-black/40 backdrop-blur-sm px-6"
                @click.self="showLogoutConfirm = false"
            >
                <Transition
                    enter-active-class="transition-all duration-200 ease-[cubic-bezier(0.25,1,0.5,1)]"
                    enter-from-class="scale-90 opacity-0"
                    enter-to-class="scale-100 opacity-100"
                    leave-active-class="transition-all duration-150 ease-in"
                    leave-from-class="scale-100 opacity-100"
                    leave-to-class="scale-90 opacity-0"
                >
                    <div
                        v-if="showLogoutConfirm"
                        class="w-full max-w-[320px] rounded-3xl bg-white p-6 shadow-[0_20px_60px_rgba(0,0,0,0.15)]"
                    >
                        <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-red-50 mx-auto">
                            <LogOut class="h-7 w-7 text-red-500" />
                        </div>

                        <h3 class="text-center text-lg font-bold text-[#1C1C1E]">Log Out?</h3>
                        <p class="mt-2 text-center text-sm text-gray-400">
                            You will be signed out of your Tatap account on this device.
                        </p>

                        <div class="mt-6 flex gap-3">
                            <button
                                type="button"
                                class="flex-1 rounded-2xl border border-gray-200 bg-white py-3.5 text-sm font-semibold text-[#1C1C1E] transition-all duration-200 hover:bg-gray-50 active:scale-[0.98]"
                                @click="showLogoutConfirm = false"
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                class="flex-1 rounded-2xl bg-red-500 py-3.5 text-sm font-semibold text-white shadow-[0_4px_12px_rgba(239,68,68,0.3)] transition-all duration-200 hover:bg-red-600 active:scale-[0.98]"
                                @click="logout"
                            >
                                Log Out
                            </button>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>

    <!-- Linked Accounts Sheet -->
    <Teleport to="body">
        <Transition
            enter-active-class="transition-all duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-all duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="showLinkedAccounts"
                class="fixed inset-0 z-[100] flex items-end justify-center bg-black/40 backdrop-blur-sm"
                @click.self="showLinkedAccounts = false"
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
                        v-if="showLinkedAccounts"
                        class="w-full rounded-t-[28px] bg-white px-6 pt-4 pb-8 shadow-[0_-8px_32px_rgba(0,0,0,0.12)] max-h-[85vh] overflow-y-auto sm:max-w-[480px]"
                    >
                        <div class="mx-auto mb-4 h-1 w-10 rounded-full bg-gray-200" />
                        <div class="mb-5 flex items-center justify-between">
                            <h3 class="text-lg font-bold text-[#1C1C1E]">Linked Accounts</h3>
                            <button
                                type="button"
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 transition-colors hover:bg-gray-200"
                                @click="showLinkedAccounts = false"
                            >
                                <X class="h-4 w-4 text-gray-500" />
                            </button>
                        </div>

                        <!-- Payment Channels -->
                        <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-gray-400">Payment Channels</p>
                        <div class="space-y-2 mb-6">
                            <div v-for="ch in channels" :key="ch.name" class="flex items-center justify-between rounded-xl bg-gray-50 p-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-full text-sm font-bold" :class="ch.bg + ' ' + ch.color">
                                        {{ ch.name.charAt(0) }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-[#1C1C1E]">{{ ch.name }}</p>
                                        <p class="text-xs text-emerald-500">{{ ch.tag }}</p>
                                    </div>
                                </div>
                                <CheckCircle class="h-4 w-4 text-emerald-400" />
                            </div>
                        </div>

                        <!-- Card Management -->
                        <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-gray-400">Tatap Card</p>
                        <div v-if="cardData" class="rounded-xl border border-gray-200 bg-white overflow-hidden">
                            <div class="bg-gradient-to-r from-[#10B981] to-[#34D399] p-4">
                                <div class="flex items-center justify-between">
                                    <CreditCard class="h-4 w-4 text-white/70" />
                                    <span class="rounded-full bg-white/20 px-2.5 py-0.5 text-[10px] font-semibold text-white">
                                        {{ statusConfig[cardData.status]?.label || cardData.status }}
                                    </span>
                                </div>
                                <p class="mt-3 font-mono text-lg font-bold tracking-wider text-white">{{ maskCard(cardData.card_number) }}</p>
                            </div>
                            <div class="p-3 space-y-2">
                                <div v-if="cardData.block_reason && cardData.status !== 'active'" class="text-xs text-gray-500">
                                    <span class="font-medium">Reason:</span> {{ cardData.block_reason }}
                                </div>

                                <!-- Active: show Lock + Disable -->
                                <template v-if="cardData.status === 'active'">
                                    <button type="button" class="w-full flex items-center justify-center gap-1.5 rounded-lg border border-amber-200 py-2.5 text-xs font-semibold text-amber-600 transition-colors hover:bg-amber-50 disabled:opacity-50" :disabled="processing" @click="handleLockCard">
                                        <Lock class="h-3.5 w-3.5" /> Lock my Card
                                    </button>
                                    <button type="button" class="w-full flex items-center justify-center gap-1.5 rounded-lg border border-red-200 py-2.5 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50 disabled:opacity-50" :disabled="processing" @click="handleDisableCard">
                                        <Ban class="h-3.5 w-3.5" /> Disable
                                    </button>
                                    <p class="text-[10px] text-gray-400 text-center pt-1">
                                        Lock temporarily if misplaced. Disable permanently if lost or stolen (requires admin approval).
                                    </p>
                                </template>

                                <!-- Blocked/Locked: show Unlock -->
                                <template v-else-if="cardData.status === 'blocked'">
                                    <button type="button" class="w-full flex items-center justify-center gap-1.5 rounded-lg bg-emerald-500 py-2.5 text-xs font-semibold text-white transition-colors hover:bg-emerald-600 disabled:opacity-50" :disabled="processing" @click="handleUnlockCard">
                                        <Unlock class="h-3.5 w-3.5" /> Unlock my Card
                                    </button>
                                </template>

                                <!-- Disable requested: pending -->
                                <template v-else-if="cardData.status === 'disable_requested'">
                                    <div class="flex items-center justify-center gap-1.5 rounded-lg bg-blue-50 py-2.5 text-xs font-semibold text-blue-600">
                                        <Clock class="h-3.5 w-3.5" /> Pending admin approval
                                    </div>
                                </template>

                                <!-- Disabled: no actions -->
                                <template v-else-if="cardData.status === 'disabled'">
                                    <div class="flex items-center justify-center gap-1.5 rounded-lg bg-gray-100 py-2.5 text-xs font-semibold text-gray-400">
                                        <Ban class="h-3.5 w-3.5" /> Card is permanently disabled
                                    </div>
                                </template>
                            </div>
                        </div>
                        <div v-else class="rounded-xl border border-dashed border-gray-200 bg-gray-50 p-6 text-center">
                            <CreditCard class="mx-auto h-8 w-8 text-gray-300" />
                            <p class="mt-2 text-sm font-medium text-gray-400">No card yet</p>
                            <p class="mt-1 text-xs text-gray-300">Order a physical card to manage it here</p>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>
