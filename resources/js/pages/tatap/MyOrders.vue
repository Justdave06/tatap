<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { ArrowLeft, CheckCircle, XCircle, Clock, Package, Truck, MapPin } from '@lucide/vue';
import { useTatap } from '@/composables/useTatap';

const { formatCurrency, initWallet } = useTatap();

const page = usePage<{
    user: { name: string; id: string; balance: number };
    orders: Array<{
        id: number;
        amount: number;
        payment_method: string;
        status: string;
        rejection_reason: string | null;
        date: string;
        approved_at: string | null;
    }>;
}>();

const userData = page.props.user;
if (userData?.id) initWallet(userData);

const orders = page.props.orders;

interface TimelineStep {
    key: string;
    label: string;
    icon: typeof Clock;
    done: boolean;
    active: boolean;
}

const STATUS_FLOW: { status: string; steps: Omit<TimelineStep, 'done' | 'active'>[] }[] = [
    {
        status: 'pending',
        steps: [
            { key: 'placed', label: 'Order Placed', icon: Package },
            { key: 'payment', label: 'Payment Confirmed', icon: Clock },
            { key: 'packing', label: 'Packing', icon: Package },
            { key: 'ready', label: 'Ready for Delivery', icon: Truck },
            { key: 'delivered', label: 'Delivered', icon: CheckCircle },
        ],
    },
    {
        status: 'approved',
        steps: [
            { key: 'placed', label: 'Order Placed', icon: Package },
            { key: 'payment', label: 'Payment Confirmed', icon: CheckCircle },
            { key: 'packing', label: 'Packing', icon: Clock },
            { key: 'ready', label: 'Ready for Delivery', icon: Truck },
            { key: 'delivered', label: 'Delivered', icon: CheckCircle },
        ],
    },
];

function getTimeline(orderStatus: string): TimelineStep[] {
    const flow = STATUS_FLOW.find(f => f.status === orderStatus) || STATUS_FLOW[0];
    const doneCount = orderStatus === 'pending' ? 1 : orderStatus === 'approved' ? 2 : 1;
    return flow.steps.map((s, i) => ({
        ...s,
        done: i < doneCount,
        active: i === doneCount - 1,
    }));
}

function formatDate(iso: string): string {
    return new Date(iso).toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}
</script>

<template>
    <Head title="My Orders" />

    <div class="px-5 pt-4 pb-8">
        <div class="mb-4 flex items-center gap-3">
            <button type="button" class="flex h-10 w-10 items-center justify-center rounded-xl bg-gray-100 transition-colors hover:bg-gray-200" @click="router.visit('/tatap', { preserveState: true })">
                <ArrowLeft class="h-5 w-5 text-[#1C1C1E]" />
            </button>
            <h1 class="text-lg font-bold text-[#1C1C1E]">My Orders</h1>
        </div>

        <div v-if="orders.length" class="space-y-4">
            <div v-for="order in orders" :key="order.id" class="rounded-2xl border border-gray-100 bg-white overflow-hidden">
                <div class="flex items-center justify-between border-b border-gray-50 px-4 py-3">
                    <p class="text-xs font-medium text-gray-400">#TATAP-{{ order.id }}</p>
                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-semibold capitalize"
                        :class="order.status === 'approved' ? 'bg-emerald-50 text-emerald-600' : order.status === 'rejected' ? 'bg-red-50 text-red-600' : 'bg-amber-50 text-amber-600'">
                        {{ order.status === 'rejected' ? 'Rejected' : order.status === 'approved' ? 'On the way' : 'Processing' }}
                    </span>
                </div>

                <!-- Vertical Timeline -->
                <div class="px-4 py-4">
                    <div class="relative flex flex-col gap-0">
                        <div v-for="(step, i) in getTimeline(order.status)" :key="step.key" class="flex items-stretch gap-3">
                            <div class="flex flex-col items-center">
                                <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full z-10"
                                    :class="step.done ? 'bg-[#10B981]' : 'bg-gray-200'">
                                    <component :is="step.icon" class="h-3.5 w-3.5" :class="step.done ? 'text-white' : 'text-gray-400'" />
                                </div>
                                <div v-if="i < getTimeline(order.status).length - 1" class="mt-0 w-0.5 flex-1 min-h-[20px]"
                                    :class="step.done ? 'bg-[#10B981]' : 'bg-gray-200'" />
                            </div>
                            <div class="pb-5 flex items-center">
                                <p class="text-sm font-medium" :class="step.active ? 'text-[#10B981] font-bold' : step.done ? 'text-[#1C1C1E]' : 'text-gray-300'">
                                    {{ step.label }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="border-t border-gray-50 px-4 py-3 space-y-1">
                    <div class="flex justify-between text-xs">
                        <span class="text-gray-400">Amount</span>
                        <span class="font-semibold text-[#1C1C1E]">{{ formatCurrency(order.amount) }}</span>
                    </div>
                    <div class="flex justify-between text-xs">
                        <span class="text-gray-400">Payment</span>
                        <span class="font-medium text-[#1C1C1E] capitalize">{{ order.payment_method.replace('_', ' ') }}</span>
                    </div>
                    <div class="flex justify-between text-xs">
                        <span class="text-gray-400">Ordered</span>
                        <span class="text-gray-500">{{ formatDate(order.date) }}</span>
                    </div>
                    <div v-if="order.approved_at" class="flex justify-between text-xs">
                        <span class="text-gray-400">Approved</span>
                        <span class="text-gray-500">{{ formatDate(order.approved_at) }}</span>
                    </div>
                    <p v-if="order.rejection_reason" class="mt-1 text-[10px] text-red-500">Reason: {{ order.rejection_reason }}</p>
                </div>
            </div>
        </div>

        <div v-else class="flex flex-col items-center py-16">
            <Package class="h-12 w-12 text-gray-200" />
            <p class="mt-3 text-sm font-medium text-gray-400">No orders yet</p>
            <button type="button" class="mt-4 rounded-xl bg-[#10B981] px-6 py-2.5 text-sm font-semibold text-white" @click="router.visit('/tatap/order-card', { preserveState: true })">
                Order a Card
            </button>
        </div>
    </div>
</template>
