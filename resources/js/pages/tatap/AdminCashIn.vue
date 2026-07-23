<script setup lang="ts">
import { Head, usePage, router } from '@inertiajs/vue3';
import { CheckCircle, XCircle, ArrowLeft, Clock } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import { useTatap } from '@/composables/useTatap';

const { formatCurrency } = useTatap();

const page = usePage<{
    pendingCashIns: CashInRequest[];
    approvedCashIns: CashInRequest[];
}>();

interface CashInRequest {
    id: number;
    user_name: string;
    user_tatap_id: string;
    amount: number;
    channel: string | null;
    reference: string | null;
    date: string;
}

const pendingCashIns = ref<CashInRequest[]>(page.props.pendingCashIns);
const approvedCashIns = ref<CashInRequest[]>(page.props.approvedCashIns);
const processingId = ref<number | null>(null);

const basePath = '/tatap';

async function handleApprove(id: number) {
    processingId.value = id;

    try {
        const res = await fetch(`/api/admin/tatap/cash-ins/${id}/approve`, {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
        });
        const data = await res.json();

        if (data.success) {
            const tx = pendingCashIns.value.find((c) => c.id === id);

            if (tx) {
                approvedCashIns.value.unshift(tx);
                pendingCashIns.value = pendingCashIns.value.filter((c) => c.id !== id);
            }

            toast.success(data.message, { duration: 3000 });
        } else {
            toast.error(data.error || 'Failed to approve', { duration: 3000 });
        }
    } catch {
        toast.error('Network error', { duration: 3000 });
    } finally {
        processingId.value = null;
    }
}

async function handleReject(id: number) {
    processingId.value = id;

    try {
        const res = await fetch(`/api/admin/tatap/cash-ins/${id}/reject`, {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
        });
        const data = await res.json();

        if (data.success) {
            pendingCashIns.value = pendingCashIns.value.filter((c) => c.id !== id);
            toast.success(data.message, { duration: 3000 });
        } else {
            toast.error(data.error || 'Failed to reject', { duration: 3000 });
        }
    } catch {
        toast.error('Network error', { duration: 3000 });
    } finally {
        processingId.value = null;
    }
}

function formatDate(dateStr: string): string {
    const d = new Date(dateStr);

    return d.toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' }) + ' ' +
        d.toLocaleTimeString('en-PH', { hour: 'numeric', minute: '2-digit', hour12: true });
}
</script>

<template>
    <Head title="Cash-in Approval" />

    <div class="px-5 pt-4">
        <div class="mb-6 flex items-center gap-3">
            <button
                type="button"
                class="flex h-10 w-10 items-center justify-center rounded-xl bg-gray-100 transition-colors hover:bg-gray-200"
                @click="router.visit(basePath, { preserveState: true })"
            >
                <ArrowLeft class="h-5 w-5 text-[#1C1C1E]" />
            </button>
            <div>
                <h1 class="text-lg font-bold text-[#1C1C1E]">Cash-in Approval</h1>
                <p class="text-xs text-gray-400">Verify and approve top-up requests</p>
            </div>
        </div>

        <div v-if="pendingCashIns.length === 0" class="flex flex-col items-center gap-3 py-16">
            <div class="flex h-16 w-16 items-center justify-center rounded-full bg-gray-100">
                <CheckCircle class="h-8 w-8 text-gray-400" />
            </div>
            <p class="text-sm font-medium text-gray-500">No pending cash-in requests</p>
            <p class="text-xs text-gray-400 text-center">All top-up requests have been processed</p>
        </div>

        <div v-else class="space-y-3">
            <p class="text-sm font-semibold text-amber-600 flex items-center gap-2">
                <span class="flex h-5 w-5 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-amber-600">
                    {{ pendingCashIns.length }}
                </span>
                Pending {{ pendingCashIns.length === 1 ? 'request' : 'requests' }}
            </p>

            <div
                v-for="item in pendingCashIns"
                :key="item.id"
                class="rounded-2xl bg-white p-4 shadow-[0_2px_12px_rgba(0,0,0,0.06)]"
            >
                <div class="flex items-start justify-between mb-3">
                    <div>
                        <p class="text-sm font-semibold text-[#1C1C1E]">{{ item.user_name }}</p>
                        <p class="text-xs text-gray-400 font-mono">{{ item.user_tatap_id }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-lg font-bold text-[#10B981]">{{ formatCurrency(item.amount) }}</p>
                        <p class="text-xs text-gray-400">{{ item.channel || 'Manual' }}</p>
                    </div>
                </div>

                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-1 text-xs text-gray-400">
                        <Clock class="h-3 w-3" />
                        {{ formatDate(item.date) }}
                    </div>
                    <div v-if="item.reference" class="text-xs text-gray-400 font-mono">
                        {{ item.reference }}
                    </div>
                </div>

                <div class="flex gap-2">
                    <button
                        type="button"
                        class="flex-1 flex items-center justify-center gap-1.5 rounded-xl bg-[#10B981] py-3 text-sm font-semibold text-white transition-all duration-200 hover:bg-[#059669] active:scale-[0.98] disabled:opacity-50"
                        :disabled="processingId === item.id"
                        @click="handleApprove(item.id)"
                    >
                        <CheckCircle v-if="processingId !== item.id" class="h-4 w-4" />
                        <div v-else class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white" />
                        {{ processingId === item.id ? 'Processing...' : 'Approve' }}
                    </button>
                    <button
                        type="button"
                        class="flex-1 flex items-center justify-center gap-1.5 rounded-xl border border-red-200 bg-red-50 py-3 text-sm font-semibold text-red-500 transition-all duration-200 hover:bg-red-100 active:scale-[0.98] disabled:opacity-50"
                        :disabled="processingId === item.id"
                        @click="handleReject(item.id)"
                    >
                        <XCircle class="h-4 w-4" />
                        Reject
                    </button>
                </div>
            </div>
        </div>

        <div v-if="approvedCashIns.length > 0" class="mt-8 mb-8">
            <div class="flex items-center gap-2 mb-3">
                <div class="h-px flex-1 bg-gray-100" />
                <p class="text-xs font-medium text-gray-400">Recently Approved</p>
                <div class="h-px flex-1 bg-gray-100" />
            </div>

            <div class="space-y-2">
                <div
                    v-for="item in approvedCashIns.slice(0, 10)"
                    :key="item.id"
                    class="flex items-center justify-between rounded-xl bg-gray-50 p-3"
                >
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-[#1C1C1E] truncate">{{ item.user_name }}</p>
                        <p class="text-xs text-gray-400">{{ formatDate(item.date) }}</p>
                    </div>
                    <div class="text-right ml-3">
                        <p class="text-sm font-bold text-[#10B981]">{{ formatCurrency(item.amount) }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
