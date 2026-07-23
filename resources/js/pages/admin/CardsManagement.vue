<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Shield, ShieldOff, Ban, RotateCcw, CreditCard, AlertTriangle, MoreHorizontal, CheckCircle, XCircle, Clock } from '@lucide/vue';
import { ref, computed } from 'vue';

interface CardRow {
    id: number;
    user_id: number;
    user_name: string;
    user_email: string;
    card_number: string;
    status: string;
    blocked_at: string | null;
    block_reason: string | null;
    disable_requested_at: string | null;
    created_at: string;
}

const props = defineProps<{
    cards: CardRow[];
}>();

type Tab = 'active' | 'blocked' | 'disabled';
const activeTab = ref<Tab>('active');
const cards = ref<CardRow[]>(Array.isArray(props.cards) ? props.cards : []);
const processing = ref(false);
const showDropdown = ref<number | null>(null);

const activeCards = computed(() => cards.value.filter(c => c.status === 'active'));
const blockedCards = computed(() => cards.value.filter(c => c.status === 'blocked'));
const disabledCards = computed(() => cards.value.filter(c => c.status === 'disabled'));
const disableRequests = computed(() => cards.value.filter(c => c.status === 'disable_requested'));

const tabs = computed(() => [
    { key: 'active' as Tab, label: 'Active', count: activeCards.value.length },
    { key: 'blocked' as Tab, label: 'Locked', count: blockedCards.value.length },
    { key: 'disabled' as Tab, label: 'Disabled', count: disabledCards.value.length },
]);

const showBlockModal = ref(false);
const showDisableModal = ref(false);
const showReactivateModal = ref(false);
const targetCard = ref<CardRow | null>(null);
const reasonText = ref('');

function openBlockModal(card: CardRow) {
    showDropdown.value = null;
    targetCard.value = card;
    reasonText.value = '';
    showBlockModal.value = true;
}

function openDisableModal(card: CardRow) {
    showDropdown.value = null;
    targetCard.value = card;
    reasonText.value = '';
    showDisableModal.value = true;
}

function openReactivateModal(card: CardRow) {
    showDropdown.value = null;
    targetCard.value = card;
    showReactivateModal.value = true;
}

function toggleDropdown(id: number) {
    showDropdown.value = showDropdown.value === id ? null : id;
}

const csrfToken = () => (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '';

async function apiCall(url: string, body?: object) {
    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
        body: body ? JSON.stringify(body) : undefined,
    });
    const data = await res.json();
    if (!res.ok) { alert(data.error || 'Failed'); return null; }
    return data;
}

function updateCardInList(data: { card: CardRow }) {
    const idx = cards.value.findIndex(c => c.id === data.card.id);
    if (idx !== -1) cards.value[idx] = { ...cards.value[idx], ...data.card };
}

async function confirmBlock() {
    if (!targetCard.value || processing.value) return;
    processing.value = true; showBlockModal.value = false;
    const data = await apiCall(`/06062001djc/ceo/admin/cards/${targetCard.value.id}/block`, { reason: reasonText.value });
    if (data) updateCardInList(data);
    processing.value = false; targetCard.value = null;
}

async function confirmDisable() {
    if (!targetCard.value || processing.value) return;
    processing.value = true; showDisableModal.value = false;
    const data = await apiCall(`/06062001djc/ceo/admin/cards/${targetCard.value.id}/disable`, { reason: reasonText.value });
    if (data) updateCardInList(data);
    processing.value = false; targetCard.value = null;
}

async function confirmReactivate() {
    if (!targetCard.value || processing.value) return;
    processing.value = true; showReactivateModal.value = false;
    const data = await apiCall(`/06062001djc/ceo/admin/cards/${targetCard.value.id}/activate`);
    if (data) updateCardInList(data);
    processing.value = false; targetCard.value = null;
}

async function approveDisableRequest(card: CardRow) {
    if (processing.value) return;
    processing.value = true;
    const data = await apiCall(`/06062001djc/ceo/admin/cards/${card.id}/approve-disable`);
    if (data) updateCardInList(data);
    processing.value = false;
}

async function rejectDisableRequest(card: CardRow) {
    if (processing.value) return;
    processing.value = true;
    const data = await apiCall(`/06062001djc/ceo/admin/cards/${card.id}/reject-disable`);
    if (data) updateCardInList(data);
    processing.value = false;
}

function maskCard(num: string): string {
    if (num.length <= 4) return num;
    return '**** ' + num.slice(-4);
}

function formatDate(iso: string | null): string {
    if (!iso) return '';
    return new Date(iso).toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}
</script>

<template>
    <Head title="Cards Management" />

    <div class="p-6">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Cards Management</h1>
            <span class="text-sm text-gray-500">{{ cards.length }} card(s)</span>
        </div>

        <!-- Disable Requests (above tabs) -->
        <div v-if="disableRequests.length > 0" class="mb-4 space-y-2">
            <p class="text-xs font-semibold uppercase tracking-wider text-blue-600">Pending Disable Requests ({{ disableRequests.length }})</p>
            <div v-for="card in disableRequests" :key="card.id" class="rounded-xl border border-blue-200 bg-blue-50 overflow-hidden">
                <div class="flex items-center justify-between p-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-100">
                            <Clock class="h-4 w-4 text-blue-500" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-900 truncate">{{ card.user_name }}</p>
                            <p class="text-xs text-gray-500 font-mono">{{ maskCard(card.card_number) }}</p>
                            <p class="text-[10px] text-gray-400 truncate">{{ card.block_reason || 'No reason' }}</p>
                        </div>
                    </div>
                    <div class="flex gap-2 shrink-0">
                        <button type="button" class="rounded-lg bg-emerald-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-600 disabled:opacity-50" :disabled="processing" @click="approveDisableRequest(card)">
                            <CheckCircle class="h-3 w-3 inline mr-1" />Approve
                        </button>
                        <button type="button" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 disabled:opacity-50" :disabled="processing" @click="rejectDisableRequest(card)">
                            <XCircle class="h-3 w-3 inline mr-1" />Reject
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="flex gap-1 rounded-xl bg-gray-100 p-1 mb-6">
            <button
                v-for="tab in tabs"
                :key="tab.key"
                type="button"
                class="flex-1 rounded-lg py-2 text-xs font-semibold transition-all whitespace-nowrap"
                :class="activeTab === tab.key ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-400 hover:text-gray-600'"
                @click="activeTab = tab.key"
            >
                {{ tab.label }}
                <span class="ml-1 text-[10px]" :class="activeTab === tab.key ? 'text-emerald-600' : 'text-gray-300'">({{ tab.count }})</span>
            </button>
        </div>

        <!-- Active Cards -->
        <div v-if="activeTab === 'active'" class="space-y-3">
            <div v-if="activeCards.length === 0" class="flex flex-col items-center gap-3 py-16">
                <CreditCard class="h-12 w-12 text-gray-200" />
                <p class="text-sm font-medium text-gray-400">No active cards</p>
            </div>
            <div v-for="card in activeCards" :key="card.id" class="rounded-xl border border-gray-200 bg-white overflow-hidden">
                <div class="bg-gradient-to-r from-emerald-500 to-emerald-400 p-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <CreditCard class="h-4 w-4 text-white/70" />
                            <span class="text-xs text-white/70">{{ card.user_name }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="rounded-full bg-white/20 px-2.5 py-0.5 text-[10px] font-semibold text-white">Active</span>
                            <div class="relative">
                                <button type="button" class="rounded-full p-1 text-white/70 hover:bg-white/20 transition-colors" @click="toggleDropdown(card.id)">
                                    <MoreHorizontal class="h-4 w-4" />
                                </button>
                                <div v-if="showDropdown === card.id" class="absolute right-0 top-full mt-1 z-50 w-36 rounded-lg border border-gray-200 bg-white py-1 shadow-lg">
                                    <button type="button" class="flex w-full items-center gap-2 px-3 py-2 text-xs font-medium text-amber-600 hover:bg-amber-50" @click="openBlockModal(card)">
                                        <ShieldOff class="h-3.5 w-3.5" /> Block
                                    </button>
                                    <button type="button" class="flex w-full items-center gap-2 px-3 py-2 text-xs font-medium text-red-600 hover:bg-red-50" @click="openDisableModal(card)">
                                        <Ban class="h-3.5 w-3.5" /> Disable
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <p class="mt-3 font-mono text-lg font-bold tracking-wider text-white">{{ maskCard(card.card_number) }}</p>
                </div>
                <div class="px-4 py-2 text-xs text-gray-400">
                    Issued {{ formatDate(card.created_at) }}
                </div>
            </div>
        </div>

        <!-- Locked Cards -->
        <div v-if="activeTab === 'blocked'" class="space-y-3">
            <div v-if="blockedCards.length === 0" class="flex flex-col items-center gap-3 py-16">
                <Shield class="h-12 w-12 text-gray-200" />
                <p class="text-sm font-medium text-gray-400">No blocked cards</p>
            </div>
            <div v-for="card in blockedCards" :key="card.id" class="rounded-xl border border-amber-200 bg-white overflow-hidden">
                <div class="bg-gradient-to-r from-amber-400 to-amber-300 p-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <CreditCard class="h-4 w-4 text-white/70" />
                            <span class="text-xs text-white/70">{{ card.user_name }}</span>
                        </div>
                        <span class="rounded-full bg-white/20 px-2.5 py-0.5 text-[10px] font-semibold text-white">Blocked</span>
                    </div>
                    <p class="mt-3 font-mono text-lg font-bold tracking-wider text-white">{{ maskCard(card.card_number) }}</p>
                </div>
                <div class="px-4 py-2 flex items-center justify-between">
                    <div class="space-y-1">
                        <p v-if="card.block_reason" class="text-xs text-gray-500"><span class="font-medium">Reason:</span> {{ card.block_reason }}</p>
                        <p class="text-xs text-gray-400">Blocked {{ formatDate(card.blocked_at) }}</p>
                    </div>
                    <button type="button" class="rounded-lg bg-emerald-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-600" @click="openReactivateModal(card)">
                        <RotateCcw class="h-3 w-3 inline mr-1" />Unlock
                    </button>
                </div>
            </div>
        </div>

        <!-- Disabled Cards -->
        <div v-if="activeTab === 'disabled'" class="space-y-3">
            <div v-if="disabledCards.length === 0" class="flex flex-col items-center gap-3 py-16">
                <Ban class="h-12 w-12 text-gray-200" />
                <p class="text-sm font-medium text-gray-400">No disabled cards</p>
            </div>
            <div v-for="card in disabledCards" :key="card.id" class="rounded-xl border border-red-200 bg-white overflow-hidden">
                <div class="bg-gradient-to-r from-red-400 to-red-300 p-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <CreditCard class="h-4 w-4 text-white/70" />
                            <span class="text-xs text-white/70">{{ card.user_name }}</span>
                        </div>
                        <span class="rounded-full bg-white/20 px-2.5 py-0.5 text-[10px] font-semibold text-white">Disabled</span>
                    </div>
                    <p class="mt-3 font-mono text-lg font-bold tracking-wider text-white">{{ maskCard(card.card_number) }}</p>
                </div>
                <div class="px-4 py-2 space-y-1">
                    <p v-if="card.block_reason" class="text-xs text-gray-500"><span class="font-medium">Reason:</span> {{ card.block_reason }}</p>
                    <p class="text-xs text-gray-400">Disabled {{ formatDate(card.blocked_at) }}</p>
                </div>
            </div>
        </div>
    </div>

        <!-- Reactivate Modal -->
    <Teleport to="body">
        <Transition enter-active-class="transition-all duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100" leave-active-class="transition-all duration-200" leave-from-class="opacity-100" leave-to-class="opacity-0">
            <div v-if="showReactivateModal" class="fixed inset-0 z-[200] flex items-center justify-center bg-black/40 p-4" @click.self="showReactivateModal = false">
                <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-2xl">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50">
                        <RotateCcw class="h-6 w-6 text-emerald-500" />
                    </div>
                    <h3 class="mt-3 text-lg font-bold text-gray-900">Unlock Card</h3>
                    <p class="mt-1 text-sm text-gray-500">Reactivate this card for user <strong>{{ targetCard?.user_name }}</strong>.</p>
                    <p class="mt-3 text-xs font-mono font-bold text-gray-700">{{ targetCard ? maskCard(targetCard.card_number) : '' }}</p>
                    <div class="mt-5 flex gap-3">
                        <button type="button" class="flex-1 rounded-lg border border-gray-200 py-2.5 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-50" @click="showReactivateModal = false">Cancel</button>
                        <button type="button" class="flex-1 rounded-lg bg-emerald-500 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-emerald-600" @click="confirmReactivate">Unlock</button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
