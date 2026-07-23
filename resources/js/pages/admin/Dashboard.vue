<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Users, Ban, Clock, Wallet, TrendingUp, BarChart3, RefreshCw } from '@lucide/vue';
import { ref } from 'vue';

const props = defineProps<{
    stats: {
        total_users: number;
        blocked_users: number;
        pending_cash_ins: number;
        total_wallet_balance: number;
        net_worth_fees: number;
    };
    users_per_month: Array<{ month: string; count: number }>;
    latest_report: { period: string; generated_at: string } | null;
    current_period_generated: boolean;
}>();

const prefix = '/06062001djc/ceo/admin';
const generating = ref(false);

interface StatCard {
    label: string;
    value: number;
    icon: typeof Users;
    color: string;
    bg: string;
}

const userStatCards: StatCard[] = [
    { label: 'Total Users', value: 0, icon: Users, color: 'text-blue-600', bg: 'bg-blue-50' },
    { label: 'Blocked Users', value: 0, icon: Ban, color: 'text-red-600', bg: 'bg-red-50' },
    { label: 'Pending Cash-Ins', value: 0, icon: Clock, color: 'text-amber-600', bg: 'bg-amber-50' },
];

const financialCards: StatCard[] = [
    { label: 'Total Wallet Balance', value: 0, icon: Wallet, color: 'text-teal-600', bg: 'bg-teal-50' },
    { label: 'Net Worth (2% Fees)', value: 0, icon: TrendingUp, color: 'text-violet-600', bg: 'bg-violet-50' },
];

function formatMonth(ym: string): string {
    const d = new Date(ym + '-01');
    return d.toLocaleDateString('en-PH', { month: 'short', year: '2-digit' });
}

function generateReport() {
    generating.value = true;
    router.post(`${prefix}/generate-report`, {}, {
        preserveScroll: true,
        preserveState: false,
        onFinish: () => { generating.value = false; },
    });
}
</script>

<template>
    <Head title="Admin Dashboard" />

    <div class="p-6 space-y-6">
        <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>

        <div>
            <p class="text-xs font-semibold tracking-wider text-gray-400 uppercase mb-3">Users & Activity</p>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div v-for="(card, i) in userStatCards" :key="i" class="rounded-xl border border-gray-100 bg-white p-5 shadow-xs">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-400">{{ card.label }}</p>
                            <p class="mt-1 text-3xl font-bold text-gray-900">
                                {{ [stats.total_users, stats.blocked_users, stats.pending_cash_ins][i] }}
                            </p>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl" :class="card.bg">
                            <component :is="card.icon" class="h-6 w-6" :class="card.color" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between mb-3">
                <p class="text-xs font-semibold tracking-wider text-gray-400 uppercase">Financial Overview</p>
                <button @click="generateReport" :disabled="generating"
                    class="flex items-center gap-1.5 rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-600 hover:bg-gray-50 disabled:opacity-50">
                    <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': generating }" />
                    {{ generating ? 'Generating...' : 'Generate Report' }}
                </button>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div v-for="(card, i) in financialCards" :key="i" class="rounded-xl border border-gray-100 bg-white p-5 shadow-xs">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-400">{{ card.label }}</p>
                            <p v-if="i === 0" class="mt-1 text-3xl font-bold text-gray-900">
                                ₱{{ stats.total_wallet_balance.toLocaleString('en-PH', { minimumFractionDigits: 2 }) }}
                            </p>
                            <p v-else class="mt-1 text-3xl font-bold text-gray-900">
                                ₱{{ stats.net_worth_fees.toLocaleString('en-PH', { minimumFractionDigits: 2 }) }}
                            </p>
                        </div>
                        <div class="flex h-12 w-12 items-center justify-center rounded-xl" :class="card.bg">
                            <component :is="card.icon" class="h-6 w-6" :class="card.color" />
                        </div>
                    </div>
                </div>
            </div>
            <div v-if="latest_report" class="mt-2 text-xs text-gray-400">
                Latest report: {{ latest_report.period }} &middot; generated {{ new Date(latest_report.generated_at).toLocaleDateString('en-PH', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }) }}
                <span v-if="current_period_generated" class="ml-2 text-emerald-600 font-medium">(current period)</span>
            </div>
            <div v-else class="mt-2 text-xs text-gray-400">
                No reports generated yet. Click "Generate Report" to create one.
            </div>
        </div>

        <div class="rounded-xl border border-gray-100 bg-white shadow-xs">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <div class="flex items-center gap-2">
                    <BarChart3 class="h-4 w-4 text-gray-400" />
                    <h2 class="text-sm font-semibold text-gray-900">Users per Month</h2>
                </div>
            </div>
            <div v-if="users_per_month.length" class="px-5 py-6">
                <div class="flex items-end gap-1" style="height: 160px;">
                    <div v-for="(item, i) in users_per_month" :key="i"
                        class="flex-1 flex flex-col items-center justify-end h-full">
                        <span class="text-[10px] font-medium text-gray-500 mb-1">{{ item.count }}</span>
                        <div
                            class="w-full rounded-t-sm transition-all hover:opacity-80"
                            :style="{ height: Math.max((item.count / Math.max(...users_per_month.map(u => u.count))) * 120, 4) + 'px' }"
                            :class="item.count > 0 ? 'bg-teal-500' : 'bg-gray-200'"
                        ></div>
                    </div>
                </div>
                <div class="flex gap-1 mt-2">
                    <div v-for="(item, i) in users_per_month" :key="i" class="flex-1 text-center">
                        <span class="text-[10px] text-gray-400">{{ formatMonth(item.month) }}</span>
                    </div>
                </div>
            </div>
            <div v-else class="px-5 py-8 text-center text-sm text-gray-400">
                No user data yet.
            </div>
        </div>
    </div>
</template>
