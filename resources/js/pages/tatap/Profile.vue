<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { CreditCard, LogOut, Shield, Package, IdCard } from '@lucide/vue';
import { computed, ref, onMounted } from 'vue';
import TatapCard from '@/components/tatap/TatapCard.vue';
import { useTatap } from '@/composables/useTatap';

const { userId, userName, initWallet } = useTatap();
const showLogoutConfirm = ref(false);
const page = usePage<{ user: { name: string; id: string; balance: number }; orderStatus: { hasPendingOrder: boolean; canOrder: boolean; cooldownDaysLeft: number; latestStatus: string | null } }>();
const orderStatus = computed(() => page.props.orderStatus);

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
                >
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#10B981]/10">
                        <CreditCard class="h-5 w-5 text-[#10B981]" />
                    </div>
                    <div class="min-w-0 text-left">
                        <p class="text-sm font-semibold text-[#1C1C1E]">Linked Accounts</p>
                        <p class="text-[10px] text-gray-400">Manage payment channels</p>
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
                    @click="router.visit('/tatap/cards', { preserveState: true })"
                >
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#10B981]/10">
                        <IdCard class="h-5 w-5 text-[#10B981]" />
                    </div>
                    <div class="min-w-0 text-left">
                        <p class="text-sm font-semibold text-[#1C1C1E]">Cards Management</p>
                        <p class="text-[10px] text-gray-400">Manage active, blocked &amp; disabled cards</p>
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
</template>
