<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { CheckCircle, XCircle, Eye, Search } from '@lucide/vue';
import { ref, computed } from 'vue';

interface CashInRow {
    id: number;
    user_name: string;
    user_email: string;
    amount: number;
    channel: string | null;
    receipt_url: string | null;
    status: string;
    date: string;
}

const props = defineProps<{
    pending: CashInRow[];
    approved: CashInRow[];
}>();

const searchQuery = ref('');
const processingId = ref<number | null>(null);
const showRejectModal = ref(false);
const rejectTargetId = ref<number | null>(null);
const rejectReason = ref('');
const showZoomModal = ref(false);
const zoomImageUrl = ref('');

const safePending = computed(() =>
    Array.isArray(props.pending) ? props.pending : [],
);

const safeApproved = computed(() =>
    Array.isArray(props.approved) ? props.approved : [],
);

const filteredPending = computed(() => {
    const list = safePending.value;

    if (!searchQuery.value.trim()) {
return list;
}

    const q = searchQuery.value.toLowerCase();

    return list.filter(
        (r) =>
            r.user_name.toLowerCase().includes(q) ||
            r.user_email.toLowerCase().includes(q),
    );
});

function handleApprove(id: number) {
    processingId.value = id;
    router.post(`/06062001djc/ceo/admin/cash-ins/${id}/approve`, {}, { preserveScroll: true });
}

function openRejectModal(id: number) {
    rejectTargetId.value = id;
    rejectReason.value = '';
    showRejectModal.value = true;
}

function confirmReject() {
    if (rejectTargetId.value === null) {
return;
}

    processingId.value = rejectTargetId.value;
    showRejectModal.value = false;
    router.post(`/06062001djc/ceo/admin/cash-ins/${rejectTargetId.value}/reject`, {
        reason: rejectReason.value,
    }, { preserveScroll: true });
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

    return d.toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' }) +
        ' ' + d.toLocaleTimeString('en-PH', { hour: 'numeric', minute: '2-digit', hour12: true });
}
</script>

<template>
    <Head title="Cash-In Approval" />

    <div class="flex flex-col gap-6 p-6">
        <div class="flex flex-col gap-1">
            <h1 class="text-2xl font-bold text-gray-900">Cash-In Approval</h1>
            <p class="text-sm text-gray-500">Verify receipts and approve cash-in requests</p>
        </div>

        <!-- Pending Queue -->
        <div v-if="safePending.length === 0" class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-gray-200 py-16">
            <CheckCircle class="h-10 w-10 text-gray-300" />
            <p class="text-sm font-medium text-gray-500">No pending cash-in requests</p>
            <p class="text-xs text-gray-400">All requests have been processed</p>
        </div>

        <div v-else class="space-y-4">
            <div class="flex items-center gap-3">
                <span class="text-sm font-semibold text-amber-600 flex items-center gap-2">
                    <span class="flex h-5 w-5 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-amber-600">
                        {{ safePending.length }}
                    </span>
                    Pending {{ safePending.length === 1 ? 'request' : 'requests' }}
                </span>
                <div class="relative ml-auto max-w-xs">
                    <Search class="absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-gray-400" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search..."
                        class="w-full rounded-lg border border-gray-200 py-1.5 pl-8 pr-3 text-xs outline-none focus:border-blue-500"
                    />
                </div>
            </div>

            <div class="overflow-x-auto rounded-xl border border-gray-200">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs font-medium uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">User</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                            <th class="px-4 py-3">Channel</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3">Receipt</th>
                            <th class="px-4 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr
                            v-for="item in filteredPending"
                            :key="item.id"
                            class="transition-colors hover:bg-gray-50/50"
                        >
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-900">{{ item.user_name }}</p>
                                <p class="text-xs text-gray-400">{{ item.user_email }}</p>
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-gray-900">
                                {{ formatCurrency(item.amount) }}
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ item.channel || '—' }}</td>
                            <td class="px-4 py-3 text-xs text-gray-400 whitespace-nowrap">
                                {{ formatDate(item.date) }}
                            </td>
                            <td class="px-4 py-3">
                                <button
                                    v-if="item.receipt_url"
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-md border border-gray-200 px-2.5 py-1 text-xs font-medium text-gray-600 transition-colors hover:bg-gray-50"
                                    @click="openZoom(item.receipt_url!)"
                                >
                                    <Eye class="h-3 w-3" />
                                    View Receipt
                                </button>
                                <span v-else class="text-xs text-gray-400">No receipt</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-center gap-2">
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-medium text-emerald-600 transition-colors hover:bg-emerald-100 disabled:opacity-50"
                                        :disabled="processingId === item.id"
                                        @click="handleApprove(item.id)"
                                    >
                                        <div
                                            v-if="processingId === item.id"
                                            class="h-3 w-3 animate-spin rounded-full border-2 border-emerald-600 border-t-transparent"
                                        />
                                        <CheckCircle v-else class="h-3.5 w-3.5" />
                                        {{ processingId === item.id ? '...' : 'Approve' }}
                                    </button>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-red-600 transition-colors hover:bg-red-50 disabled:opacity-50"
                                        :disabled="processingId === item.id"
                                        @click="openRejectModal(item.id)"
                                    >
                                        <XCircle class="h-3.5 w-3.5" />
                                        Reject
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Approved History -->
        <div v-if="safeApproved.length > 0" class="mt-4">
            <div class="mb-3 flex items-center gap-2">
                <div class="h-px flex-1 bg-gray-100" />
                <span class="text-xs font-medium text-gray-400">Approved History</span>
                <div class="h-px flex-1 bg-gray-100" />
            </div>

            <div class="overflow-x-auto rounded-xl border border-gray-200">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs font-medium uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">User</th>
                            <th class="px-4 py-3 text-right">Amount</th>
                            <th class="px-4 py-3">Channel</th>
                            <th class="px-4 py-3">Date</th>
                            <th class="px-4 py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr
                            v-for="item in safeApproved.slice(0, 20)"
                            :key="item.id"
                            class="text-gray-500"
                        >
                            <td class="px-4 py-2.5">
                                <p class="font-medium text-gray-900">{{ item.user_name }}</p>
                            </td>
                            <td class="px-4 py-2.5 text-right font-semibold text-gray-900">
                                {{ formatCurrency(item.amount) }}
                            </td>
                            <td class="px-4 py-2.5 text-xs">{{ item.channel || '—' }}</td>
                            <td class="px-4 py-2.5 text-xs whitespace-nowrap">{{ formatDate(item.date) }}</td>
                            <td class="px-4 py-2.5 text-center">
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-600">
                                    <CheckCircle class="h-3 w-3" />
                                    Approved
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Receipt Zoom Modal -->
    <Teleport to="body">
        <Transition
            enter-active-class="transition-all duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-all duration-200"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="showZoomModal"
                class="fixed inset-0 z-[200] flex items-center justify-center bg-black/70 p-4"
                @click.self="showZoomModal = false"
            >
                <div class="relative max-h-[90vh] max-w-[90vw] overflow-auto rounded-xl bg-white p-2 shadow-2xl">
                    <button
                        type="button"
                        class="absolute right-2 top-2 flex h-8 w-8 items-center justify-center rounded-full bg-white/80 text-gray-600 shadow backdrop-blur transition-colors hover:bg-white"
                        @click="showZoomModal = false"
                    >
                        <XCircle class="h-5 w-5" />
                    </button>
                    <img
                        :src="zoomImageUrl"
                        alt="Receipt preview"
                        class="max-h-[85vh] max-w-[85vw] rounded-lg object-contain"
                    />
                </div>
            </div>
        </Transition>
    </Teleport>

    <!-- Reject Reason Modal -->
    <Teleport to="body">
        <Transition
            enter-active-class="transition-all duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-all duration-200"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="showRejectModal"
                class="fixed inset-0 z-[200] flex items-center justify-center bg-black/40 p-4"
                @click.self="showRejectModal = false"
            >
                <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-2xl">
                    <h3 class="text-lg font-bold text-gray-900">Reject Cash-In</h3>
                    <p class="mt-1 text-sm text-gray-500">Optionally provide a reason for the rejection.</p>

                    <textarea
                        v-model="rejectReason"
                        rows="3"
                        placeholder="Reason for rejection (optional)"
                        class="mt-4 w-full rounded-lg border border-gray-200 p-3 text-sm outline-none focus:border-red-400 focus:ring-1 focus:ring-red-400"
                    />

                    <div class="mt-5 flex gap-3">
                        <button
                            type="button"
                            class="flex-1 rounded-lg border border-gray-200 py-2.5 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-50"
                            @click="showRejectModal = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="button"
                            class="flex-1 rounded-lg bg-red-500 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-red-600"
                            @click="confirmReject"
                        >
                            Confirm Reject
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
