<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { CheckCircle, XCircle, Eye, Search, CreditCard, MapPin, Phone, Package, Truck, ShoppingBag, Ban } from '@lucide/vue';
import { ref, computed } from 'vue';

interface CardOrderRow {
    id: number;
    user_name: string;
    user_email: string;
    full_name: string;
    shipping_address: string;
    phone: string;
    payment_method: string;
    amount: number;
    receipt_url: string | null;
    status: string;
    date: string;
}

const props = defineProps<{
    pending: CardOrderRow[];
    active: CardOrderRow[];
    history: CardOrderRow[];
}>();

const searchQuery = ref('');
const processingId = ref<number | null>(null);
const showRejectModal = ref(false);
const rejectTargetId = ref<number | null>(null);
const rejectReason = ref('');
const showZoomModal = ref(false);
const zoomImageUrl = ref('');
const showCancelModal = ref(false);
const cancelTargetId = ref<number | null>(null);
const cancelReason = ref('');

const safePending = computed(() => Array.isArray(props.pending) ? props.pending : []);
const safeActive = computed(() => Array.isArray(props.active) ? props.active : []);
const safeHistory = computed(() => Array.isArray(props.history) ? props.history : []);

const filteredPending = computed(() => {
    const list = safePending.value;
    if (!searchQuery.value.trim()) return list;
    const q = searchQuery.value.toLowerCase();
    return list.filter(r => r.user_name.toLowerCase().includes(q) || r.user_email.toLowerCase().includes(q));
});

const statusLabels: Record<string, string> = {
    confirmed: 'Order Confirmed',
    approved: 'Approved',
    packing: 'Packing',
    ready: 'Ready for Delivery',
    delivered: 'Delivered',
    cancelled: 'Cancelled',
    rejected: 'Rejected',
    pending: 'Pending',
};

function handleApprove(id: number) {
    processingId.value = id;
    router.post(`/06062001djc/ceo/admin/card-orders/${id}/approve`, {}, { preserveScroll: true, onFinish: () => { processingId.value = null; } });
}

function handleUpdateStatus(id: number, status: string) {
    if (status === 'cancelled') {
        cancelTargetId.value = id;
        cancelReason.value = '';
        showCancelModal.value = true;
        return;
    }
    processingId.value = id;
    router.post(`/06062001djc/ceo/admin/card-orders/${id}/status`, { status }, { preserveScroll: true, onFinish: () => { processingId.value = null; } });
}

function confirmCancel() {
    if (cancelTargetId.value === null) return;
    processingId.value = cancelTargetId.value;
    showCancelModal.value = false;
    router.post(`/06062001djc/ceo/admin/card-orders/${cancelTargetId.value}/status`, {
        status: 'cancelled',
        reason: cancelReason.value || 'Cancelled by admin',
    }, { preserveScroll: true, onFinish: () => { processingId.value = null; } });
}

function openRejectModal(id: number) {
    rejectTargetId.value = id;
    rejectReason.value = '';
    showRejectModal.value = true;
}

function confirmReject() {
    if (rejectTargetId.value === null) return;
    processingId.value = rejectTargetId.value;
    showRejectModal.value = false;
    router.post(`/06062001djc/ceo/admin/card-orders/${rejectTargetId.value}/reject`, {
        reason: rejectReason.value,
    }, { preserveScroll: true, onFinish: () => { processingId.value = null; } });
}

function openZoom(url: string) {
    zoomImageUrl.value = url;
    showZoomModal.value = true;
}

function formatCurrency(n: number): string {
    return `₱${n.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

function formatDate(dateStr: string): string {
    const d = new Date(dateStr);
    return d.toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' })
        + ' ' + d.toLocaleTimeString('en-PH', { hour: 'numeric', minute: '2-digit', hour12: true });
}

function statusBadgeClass(status: string): string {
    const map: Record<string, string> = {
        confirmed: 'bg-emerald-50 text-emerald-600',
        approved: 'bg-emerald-50 text-emerald-600',
        packing: 'bg-blue-50 text-blue-600',
        ready: 'bg-amber-50 text-amber-600',
        delivered: 'bg-gray-100 text-gray-500',
        rejected: 'bg-red-50 text-red-600',
        cancelled: 'bg-red-50 text-red-600',
    };
    return map[status] || 'bg-gray-50 text-gray-500';
}

function statusIcon(status: string) {
    const map: Record<string, any> = {
        confirmed: CheckCircle,
        approved: CheckCircle,
        packing: Package,
        ready: ShoppingBag,
        delivered: Truck,
        rejected: XCircle,
        cancelled: Ban,
    };
    return map[status] || CheckCircle;
}
</script>

<template>
    <Head title="Card Orders" />
    <div class="flex flex-col gap-6 p-6">
        <div class="flex flex-col gap-1">
            <h1 class="text-2xl font-bold text-gray-900">Card Orders</h1>
            <p class="text-sm text-gray-500">Review card orders and manage fulfillment</p>
        </div>

        <div class="relative max-w-xs">
            <Search class="absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-gray-400" />
            <input v-model="searchQuery" type="text" placeholder="Search pending orders..." class="w-full rounded-lg border border-gray-200 py-1.5 pl-8 pr-3 text-xs outline-none focus:border-blue-500" />
        </div>

        <!-- Pending: Awaiting Approval -->
        <div>
            <div class="mb-3 flex items-center gap-2">
                <span class="text-sm font-semibold text-amber-600 flex items-center gap-2">
                    <span class="flex h-5 w-5 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-amber-600">{{ safePending.length }}</span>
                    Pending {{ safePending.length === 1 ? 'Order' : 'Orders' }}
                </span>
            </div>

            <div v-if="safePending.length === 0" class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-gray-200 py-10">
                <CreditCard class="h-8 w-8 text-gray-300" />
                <p class="text-sm font-medium text-gray-500">No pending orders</p>
            </div>

            <div v-else class="space-y-4">
                <div v-for="item in filteredPending" :key="item.id" class="rounded-xl border border-gray-200 bg-white p-4">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 flex-1 space-y-3">
                            <div class="flex items-center gap-2">
                                <p class="font-semibold text-gray-900">{{ item.full_name }}</p>
                                <span class="rounded bg-gray-100 px-2 py-0.5 text-[10px] font-medium text-gray-500">{{ item.user_email }}</span>
                            </div>
                            <div class="flex flex-wrap gap-4 text-xs text-gray-500">
                                <span class="inline-flex items-center gap-1"><MapPin class="h-3 w-3" /> {{ item.shipping_address }}</span>
                                <span class="inline-flex items-center gap-1"><Phone class="h-3 w-3" /> {{ item.phone }}</span>
                            </div>
                            <div class="flex items-center gap-3 text-sm">
                                <span class="font-bold text-gray-900">{{ formatCurrency(item.amount) }}</span>
                                <span class="text-xs text-gray-400">{{ formatDate(item.date) }}</span>
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <button v-if="item.receipt_url" type="button" class="inline-flex items-center gap-1 rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-600 transition-colors hover:bg-gray-50" @click="openZoom(item.receipt_url!)">
                                <Eye class="h-3.5 w-3.5" /> Receipt
                            </button>
                            <button type="button" class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-medium text-emerald-600 transition-colors hover:bg-emerald-100 disabled:opacity-50" :disabled="processingId === item.id" @click="handleApprove(item.id)">
                                <div v-if="processingId === item.id" class="h-3 w-3 animate-spin rounded-full border-2 border-emerald-600 border-t-transparent" />
                                <CheckCircle v-else class="h-3.5 w-3.5" />
                                {{ processingId === item.id ? '...' : 'Confirm' }}
                            </button>
                            <button type="button" class="inline-flex items-center gap-1 rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-red-600 transition-colors hover:bg-red-50 disabled:opacity-50" :disabled="processingId === item.id" @click="openRejectModal(item.id)">
                                <XCircle class="h-3.5 w-3.5" /> Reject
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Active: In Fulfillment -->
        <div v-if="safeActive.length > 0">
            <div class="mb-3 flex items-center gap-2">
                <div class="h-px flex-1 bg-gray-100" />
                <span class="text-xs font-medium text-gray-400">In Fulfillment</span>
                <div class="h-px flex-1 bg-gray-100" />
            </div>
            <div class="space-y-4">
                <div v-for="item in safeActive" :key="item.id" class="rounded-xl border border-gray-200 bg-white p-4">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 flex-1 space-y-3">
                            <div class="flex items-center gap-2">
                                <p class="font-semibold text-gray-900">{{ item.full_name }}</p>
                                <span class="rounded bg-gray-100 px-2 py-0.5 text-[10px] font-medium text-gray-500">{{ item.user_email }}</span>
                            </div>
                            <div class="flex flex-wrap gap-4 text-xs text-gray-500">
                                <span class="inline-flex items-center gap-1"><MapPin class="h-3 w-3" /> {{ item.shipping_address }}</span>
                                <span class="inline-flex items-center gap-1"><Phone class="h-3 w-3" /> {{ item.phone }}</span>
                            </div>
                            <div class="flex items-center gap-3 text-sm">
                                <span class="font-bold text-gray-900">{{ formatCurrency(item.amount) }}</span>
                                <span class="text-xs text-gray-400">{{ formatDate(item.date) }}</span>
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <div class="flex items-center gap-1 rounded-lg border border-gray-200 px-2 py-1">
                                <component :is="statusIcon(item.status)" class="h-3.5 w-3.5" :class="item.status === 'confirmed' || item.status === 'approved' ? 'text-emerald-500' : item.status === 'packing' ? 'text-blue-500' : item.status === 'ready' ? 'text-amber-500' : 'text-gray-400'" />
                                <select
                                    class="text-xs font-medium bg-transparent border-none outline-none cursor-pointer py-1"
                                    :value="item.status"
                                    :disabled="processingId === item.id"
                                    @change="handleUpdateStatus(item.id, ($event.target as HTMLSelectElement).value)"
                                >
                                    <option value="confirmed">Order Confirmed</option>
                                    <option value="packing">Packing</option>
                                    <option value="ready">Ready for Delivery</option>
                                    <option value="delivered">Delivered</option>
                                    <option value="cancelled">Cancel</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- History -->
        <div v-if="safeHistory.length > 0">
            <div class="mb-3 flex items-center gap-2">
                <div class="h-px flex-1 bg-gray-100" />
                <span class="text-xs font-medium text-gray-400">History</span>
                <div class="h-px flex-1 bg-gray-100" />
            </div>
            <div class="overflow-x-auto rounded-xl border border-gray-200">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs font-medium uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Name</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-for="item in safeHistory" :key="item.id" class="text-gray-500">
                            <td class="px-4 py-2.5">
                                <p class="font-medium text-gray-900">{{ item.full_name }}</p>
                                <p class="text-xs text-gray-400">{{ item.user_email }}</p>
                            </td>
                            <td class="px-4 py-2.5 text-right font-semibold text-gray-900">{{ formatCurrency(item.amount) }}</td>
                            <td class="px-4 py-2.5 text-xs whitespace-nowrap">{{ formatDate(item.date) }}</td>
                            <td class="px-4 py-2.5 text-center">
                                <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium" :class="statusBadgeClass(item.status)">
                                    <component :is="statusIcon(item.status)" class="h-3 w-3" />
                                    {{ statusLabels[item.status] || item.status.charAt(0).toUpperCase() + item.status.slice(1) }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <Teleport to="body">
        <Transition enter-active-class="transition-all duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100" leave-active-class="transition-all duration-200" leave-from-class="opacity-100" leave-to-class="opacity-0">
            <div v-if="showZoomModal" class="fixed inset-0 z-[200] flex items-center justify-center bg-black/70 p-4" @click.self="showZoomModal = false">
                <div class="relative max-h-[90vh] max-w-[90vw] overflow-auto rounded-xl bg-white p-2 shadow-2xl">
                    <button type="button" class="absolute right-2 top-2 flex h-8 w-8 items-center justify-center rounded-full bg-white/80 text-gray-600 shadow backdrop-blur transition-colors hover:bg-white" @click="showZoomModal = false">
                        <XCircle class="h-5 w-5" />
                    </button>
                    <img :src="zoomImageUrl" alt="Receipt preview" class="max-h-[85vh] max-w-[85vw] rounded-lg object-contain" />
                </div>
            </div>
        </Transition>
    </Teleport>

    <Teleport to="body">
        <Transition enter-active-class="transition-all duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100" leave-active-class="transition-all duration-200" leave-from-class="opacity-100" leave-to-class="opacity-0">
            <div v-if="showRejectModal" class="fixed inset-0 z-[200] flex items-center justify-center bg-black/40 p-4" @click.self="showRejectModal = false">
                <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-2xl">
                    <h3 class="text-lg font-bold text-gray-900">Reject Card Order</h3>
                    <p class="mt-1 text-sm text-gray-500">Optionally provide a reason for the rejection.</p>
                    <textarea v-model="rejectReason" rows="3" placeholder="Reason for rejection (optional)" class="mt-4 w-full rounded-lg border border-gray-200 p-3 text-sm outline-none focus:border-red-400 focus:ring-1 focus:ring-red-400" />
                    <div class="mt-5 flex gap-3">
                        <button type="button" class="flex-1 rounded-lg border border-gray-200 py-2.5 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-50" @click="showRejectModal = false">Cancel</button>
                        <button type="button" class="flex-1 rounded-lg bg-red-500 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-red-600" @click="confirmReject">Confirm Reject</button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>

    <Teleport to="body">
        <Transition enter-active-class="transition-all duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100" leave-active-class="transition-all duration-200" leave-from-class="opacity-100" leave-to-class="opacity-0">
            <div v-if="showCancelModal" class="fixed inset-0 z-[200] flex items-center justify-center bg-black/40 p-4" @click.self="showCancelModal = false">
                <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-2xl">
                    <h3 class="text-lg font-bold text-gray-900">Cancel Card Order</h3>
                    <p class="mt-1 text-sm text-gray-500">Provide a reason for cancellation.</p>
                    <textarea v-model="cancelReason" rows="3" placeholder="Reason for cancellation" class="mt-4 w-full rounded-lg border border-gray-200 p-3 text-sm outline-none focus:border-red-400 focus:ring-1 focus:ring-red-400" />
                    <div class="mt-5 flex gap-3">
                        <button type="button" class="flex-1 rounded-lg border border-gray-200 py-2.5 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-50" @click="showCancelModal = false">Keep Order</button>
                        <button type="button" class="flex-1 rounded-lg bg-red-500 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-red-600" @click="confirmCancel">Cancel Order</button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>