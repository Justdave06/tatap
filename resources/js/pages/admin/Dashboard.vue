<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Users, Ban, Clock, CreditCard, ArrowRight } from '@lucide/vue';

defineProps<{
    stats: {
        total_users: number;
        blocked_users: number;
        pending_cash_ins: number;
        pending_card_orders: number;
    };
    recent_card_orders: Array<{
        id: number;
        user_name: string;
        amount: number;
        status: string;
        date: string;
    }>;
}>();

const prefix = '/06062001djc/ceo/admin';

interface StatCard {
    label: string;
    value: number;
    icon: typeof Users;
    color: string;
    bg: string;
}

const statCards: StatCard[] = [
    { label: 'Total Users', value: 0, icon: Users, color: 'text-blue-600', bg: 'bg-blue-50' },
    { label: 'Blocked Users', value: 0, icon: Ban, color: 'text-red-600', bg: 'bg-red-50' },
    { label: 'Pending Cash-Ins', value: 0, icon: Clock, color: 'text-amber-600', bg: 'bg-amber-50' },
    { label: 'Pending Card Orders', value: 0, icon: CreditCard, color: 'text-emerald-600', bg: 'bg-emerald-50' },
];

function formatDate(iso: string): string {
    const d = new Date(iso);
    return d.toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}
</script>

<template>
    <Head title="Admin Dashboard" />

    <div class="p-6 space-y-6">
        <h1 class="text-2xl font-bold text-gray-900">Dashboard</h1>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div v-for="(card, i) in statCards" :key="i" class="rounded-xl border border-gray-100 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-gray-400">{{ card.label }}</p>
                        <p class="mt-1 text-3xl font-bold text-gray-900">
                            {{ [stats.total_users, stats.blocked_users, stats.pending_cash_ins, stats.pending_card_orders][i] }}
                        </p>
                    </div>
                    <div class="flex h-12 w-12 items-center justify-center rounded-xl" :class="card.bg">
                        <component :is="card.icon" class="h-6 w-6" :class="card.color" />
                    </div>
                </div>
            </div>
        </div>

        <div class="rounded-xl border border-gray-100 bg-white shadow-xs">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-gray-900">Recent Card Orders</h2>
                <Link :href="`${prefix}/card-orders`" class="flex items-center gap-1 text-xs font-medium text-emerald-600 hover:text-emerald-700">
                    View all <ArrowRight class="h-3 w-3" />
                </Link>
            </div>
            <div v-if="recent_card_orders.length" class="divide-y divide-gray-50">
                <div v-for="order in recent_card_orders" :key="order.id" class="flex items-center justify-between px-5 py-3">
                    <div>
                        <p class="text-sm font-medium text-gray-900">{{ order.user_name }}</p>
                        <p class="text-xs text-gray-400">{{ formatDate(order.date) }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm font-semibold text-gray-900">₱{{ order.amount.toLocaleString() }}</p>
                        <span class="inline-block rounded-full px-2 py-0.5 text-[10px] font-medium capitalize"
                            :class="order.status === 'approved' ? 'bg-emerald-50 text-emerald-600' : order.status === 'rejected' ? 'bg-red-50 text-red-600' : 'bg-amber-50 text-amber-600'">
                            {{ order.status }}
                        </span>
                    </div>
                </div>
            </div>
            <div v-else class="px-5 py-8 text-center text-sm text-gray-400">
                No card orders yet.
            </div>
        </div>
    </div>
</template>
