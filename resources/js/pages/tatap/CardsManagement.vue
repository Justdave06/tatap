<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { ArrowLeft, CreditCard, Shield, ShieldOff, RotateCcw, Loader2, Ban, AlertTriangle } from '@lucide/vue';
import { ref, computed } from 'vue';
import { toast } from 'vue-sonner';
import { useTatap } from '@/composables/useTatap';

interface Card {
    id: number;
    card_number: string;
    status: string;
    blocked_at: string | null;
    block_reason: string | null;
    created_at: string;
}

const page = usePage<{ user: { name: string; id: string; balance: number }; cards: Card[] }>();
const { formatCurrency, initWallet } = useTatap();

const userData = page.props.user;
if (userData?.id) initWallet(userData);

type Tab = 'active' | 'blocked' | 'disabled';
const activeTab = ref<Tab>('active');
const cards = ref<Card[]>(page.props.cards || []);
const processing = ref(false);

const activeCards = computed(() => cards.value.filter(c => c.status === 'active'));
const blockedCards = computed(() => cards.value.filter(c => c.status === 'blocked'));
const disabledCards = computed(() => cards.value.filter(c => c.status === 'disabled'));

const tabs: { key: Tab; label: string; count: number }[] = [
    { key: 'active', label: 'Active', count: 0 },
    { key: 'blocked', label: 'Blocked', count: 0 },
    { key: 'disabled', label: 'Disabled', count: 0 },
];

const tabMeta = computed(() => tabs.map(t => ({
    ...t,
    count: t.key === 'active' ? activeCards.value.length : t.key === 'blocked' ? blockedCards.value.length : disabledCards.value.length,
})));

const showBlockModal = ref(false);
const showDisableModal = ref(false);
const showReactivateModal = ref(false);
const targetCard = ref<Card | null>(null);
const reasonText = ref('');

function openBlockModal(card: Card) {
    targetCard.value = card;
    reasonText.value = '';
    showBlockModal.value = true;
}

function openDisableModal(card: Card) {
    targetCard.value = card;
    reasonText.value = '';
    showDisableModal.value = true;
}

function openReactivateModal(card: Card) {
    targetCard.value = card;
    showReactivateModal.value = true;
}

const csrfToken = computed(() => (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '');

async function confirmBlock() {
    if (!targetCard.value || processing.value) return;
    processing.value = true;
    showBlockModal.value = false;

    try {
        const res = await fetch('/tatap/cards/block', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken.value },
            body: JSON.stringify({ card_id: targetCard.value.id, reason: reasonText.value }),
        });
        const data = await res.json();
        if (!res.ok) { toast.error(data.error || 'Failed to block card'); return; }
        toast.success(data.message);
        const idx = cards.value.findIndex(c => c.id === targetCard.value!.id);
        if (idx !== -1) cards.value[idx] = { ...cards.value[idx], ...data.card };
    } catch { toast.error('Network error'); }
    finally { processing.value = false; targetCard.value = null; }
}

async function confirmDisable() {
    if (!targetCard.value || processing.value) return;
    processing.value = true;
    showDisableModal.value = false;

    try {
        const res = await fetch('/tatap/cards/disable', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken.value },
            body: JSON.stringify({ card_id: targetCard.value.id, reason: reasonText.value }),
        });
        const data = await res.json();
        if (!res.ok) { toast.error(data.error || 'Failed to disable card'); return; }
        toast.success(data.message);
        const idx = cards.value.findIndex(c => c.id === targetCard.value!.id);
        if (idx !== -1) cards.value[idx] = { ...cards.value[idx], ...data.card };
    } catch { toast.error('Network error'); }
    finally { processing.value = false; targetCard.value = null; }
}

async function confirmReactivate() {
    if (!targetCard.value || processing.value) return;
    processing.value = true;
    showReactivateModal.value = false;

    try {
        const res = await fetch('/tatap/cards/activate', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken.value },
            body: JSON.stringify({ card_id: targetCard.value.id }),
        });
        const data = await res.json();
        if (!res.ok) { toast.error(data.error || 'Failed to reactivate card'); return; }
        toast.success(data.message);
        const idx = cards.value.findIndex(c => c.id === targetCard.value!.id);
        if (idx !== -1) cards.value[idx] = { ...cards.value[idx], ...data.card };
    } catch { toast.error('Network error'); }
    finally { processing.value = false; targetCard.value = null; }
}

function maskCard(num: string): string {
    if (num.length <= 4) return num;
    return '**** ' + num.slice(-4);
}

function formatDate(iso: string): string {
    return new Date(iso).toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}
</script>

<template>
    <Head title="Cards Management" />

    <div class="px-5 pt-4 pb-8">
        <div class="mb-4 flex items-center gap-3">
            <button type="button" class="flex h-10 w-10 items-center justify-center rounded-xl bg-gray-100 transition-colors hover:bg-gray-200" @click="router.visit('/tatap', { preserveState: true })">
                <ArrowLeft class="h-5 w-5 text-[#1C1C1E]" />
            </button>
            <h1 class="text-lg font-bold text-[#1C1C1E]">Cards Management</h1>
        </div>

        <!-- Tabs -->
        <div class="flex gap-1 rounded-xl bg-[#F2F2F7] p-1 mb-5">
            <button
                v-for="tab in tabMeta"
                :key="tab.key"
                type="button"
                class="flex-1 rounded-lg py-2 text-xs font-semibold transition-all duration-200"
                :class="activeTab === tab.key ? 'bg-white text-[#1C1C1E] shadow-sm' : 'text-gray-400 hover:text-gray-600'"
                @click="activeTab = tab.key"
            >
                {{ tab.label }}
                <span class="ml-1 text-[10px]" :class="activeTab === tab.key ? 'text-[#10B981]' : 'text-gray-300'">({{ tab.count }})</span>
            </button>
        </div>

        <!-- Active Cards -->
        <div v-if="activeTab === 'active'" class="space-y-3">
            <div v-if="activeCards.length === 0" class="flex flex-col items-center gap-3 py-16">
                <CreditCard class="h-12 w-12 text-gray-200" />
                <p class="text-sm font-medium text-gray-400">No active cards</p>
                <p class="text-xs text-gray-300">Cards you order will appear here</p>
            </div>
            <div v-for="card in activeCards" :key="card.id" class="rounded-2xl border border-gray-100 bg-white overflow-hidden">
                <div class="bg-gradient-to-r from-[#10B981] to-[#34D399] p-4">
                    <div class="flex items-center justify-between">
                        <CreditCard class="h-5 w-5 text-white/70" />
                        <span class="rounded-full bg-white/20 px-2.5 py-0.5 text-[10px] font-semibold text-white">Active</span>
                    </div>
                    <p class="mt-3 font-mono text-lg font-bold tracking-wider text-white">{{ maskCard(card.card_number) }}</p>
                </div>
                <div class="flex gap-2 p-3">
                    <button type="button" class="flex-1 flex items-center justify-center gap-1.5 rounded-lg border border-amber-200 py-2 text-xs font-semibold text-amber-600 transition-colors hover:bg-amber-50" @click="openBlockModal(card)">
                        <ShieldOff class="h-3.5 w-3.5" /> Block
                    </button>
                    <button type="button" class="flex-1 flex items-center justify-center gap-1.5 rounded-lg border border-red-200 py-2 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50" @click="openDisableModal(card)">
                        <Ban class="h-3.5 w-3.5" /> Disable
                    </button>
                </div>
            </div>
        </div>

        <!-- Blocked Cards -->
        <div v-if="activeTab === 'blocked'" class="space-y-3">
            <div v-if="blockedCards.length === 0" class="flex flex-col items-center gap-3 py-16">
                <Shield class="h-12 w-12 text-gray-200" />
                <p class="text-sm font-medium text-gray-400">No blocked cards</p>
            </div>
            <div v-for="card in blockedCards" :key="card.id" class="rounded-2xl border border-amber-200 bg-white overflow-hidden">
                <div class="bg-gradient-to-r from-amber-400 to-amber-300 p-4">
                    <div class="flex items-center justify-between">
                        <CreditCard class="h-5 w-5 text-white/70" />
                        <span class="rounded-full bg-white/20 px-2.5 py-0.5 text-[10px] font-semibold text-white">Blocked</span>
                    </div>
                    <p class="mt-3 font-mono text-lg font-bold tracking-wider text-white">{{ maskCard(card.card_number) }}</p>
                </div>
                <div class="p-3 space-y-2">
                    <p v-if="card.block_reason" class="text-xs text-gray-500"><span class="font-medium">Reason:</span> {{ card.block_reason }}</p>
                    <p v-if="card.blocked_at" class="text-xs text-gray-400">Blocked {{ formatDate(card.blocked_at) }}</p>
                    <button type="button" class="w-full flex items-center justify-center gap-1.5 rounded-lg bg-[#10B981] py-2 text-xs font-semibold text-white transition-colors hover:bg-[#059669]" @click="openReactivateModal(card)">
                        <RotateCcw class="h-3.5 w-3.5" /> Reactivate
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
            <div v-for="card in disabledCards" :key="card.id" class="rounded-2xl border border-red-200 bg-white overflow-hidden">
                <div class="bg-gradient-to-r from-red-400 to-red-300 p-4">
                    <div class="flex items-center justify-between">
                        <CreditCard class="h-5 w-5 text-white/70" />
                        <span class="rounded-full bg-white/20 px-2.5 py-0.5 text-[10px] font-semibold text-white">Disabled</span>
                    </div>
                    <p class="mt-3 font-mono text-lg font-bold tracking-wider text-white">{{ maskCard(card.card_number) }}</p>
                </div>
                <div class="p-3 space-y-2">
                    <p v-if="card.block_reason" class="text-xs text-gray-500"><span class="font-medium">Reason:</span> {{ card.block_reason }}</p>
                    <p v-if="card.blocked_at" class="text-xs text-gray-400">Disabled {{ formatDate(card.blocked_at) }}</p>
                    <button type="button" class="w-full flex items-center justify-center gap-1.5 rounded-lg bg-gray-200 py-2 text-xs font-semibold text-gray-600 transition-colors hover:bg-gray-300" @click="openReactivateModal(card)">
                        <RotateCcw class="h-3.5 w-3.5" /> Reactivate
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Block Modal -->
    <Teleport to="body">
        <Transition enter-active-class="transition-all duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100" leave-active-class="transition-all duration-200" leave-from-class="opacity-100" leave-to-class="opacity-0">
            <div v-if="showBlockModal" class="fixed inset-0 z-[200] flex items-center justify-center bg-black/40 p-4" @click.self="showBlockModal = false">
                <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-2xl">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-amber-50">
                        <AlertTriangle class="h-6 w-6 text-amber-500" />
                    </div>
                    <h3 class="mt-3 text-lg font-bold text-gray-900">Block Card</h3>
                    <p class="mt-1 text-sm text-gray-500">Temporarily block this card. You can reactivate it later.</p>
                    <p class="mt-3 text-xs font-mono font-bold text-gray-700">{{ targetCard ? maskCard(targetCard.card_number) : '' }}</p>
                    <textarea v-model="reasonText" rows="2" placeholder="Reason (e.g. Lost card)" class="mt-4 w-full rounded-lg border border-gray-200 p-3 text-sm outline-none focus:border-amber-400 focus:ring-1 focus:ring-amber-400" />
                    <div class="mt-5 flex gap-3">
                        <button type="button" class="flex-1 rounded-lg border border-gray-200 py-2.5 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-50" @click="showBlockModal = false">Cancel</button>
                        <button type="button" class="flex-1 rounded-lg bg-amber-500 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-amber-600" @click="confirmBlock">Block Card</button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>

    <!-- Disable Modal -->
    <Teleport to="body">
        <Transition enter-active-class="transition-all duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100" leave-active-class="transition-all duration-200" leave-from-class="opacity-100" leave-to-class="opacity-0">
            <div v-if="showDisableModal" class="fixed inset-0 z-[200] flex items-center justify-center bg-black/40 p-4" @click.self="showDisableModal = false">
                <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-2xl">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-red-50">
                        <Ban class="h-6 w-6 text-red-500" />
                    </div>
                    <h3 class="mt-3 text-lg font-bold text-gray-900">Disable Card</h3>
                    <p class="mt-1 text-sm text-gray-500">Permanently disable this card. This cannot be undone.</p>
                    <p class="mt-3 text-xs font-mono font-bold text-gray-700">{{ targetCard ? maskCard(targetCard.card_number) : '' }}</p>
                    <textarea v-model="reasonText" rows="2" placeholder="Reason (e.g. Stolen)" class="mt-4 w-full rounded-lg border border-gray-200 p-3 text-sm outline-none focus:border-red-400 focus:ring-1 focus:ring-red-400" />
                    <div class="mt-5 flex gap-3">
                        <button type="button" class="flex-1 rounded-lg border border-gray-200 py-2.5 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-50" @click="showDisableModal = false">Cancel</button>
                        <button type="button" class="flex-1 rounded-lg bg-red-500 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-red-600" @click="confirmDisable">Disable Card</button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>

    <!-- Reactivate Modal -->
    <Teleport to="body">
        <Transition enter-active-class="transition-all duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100" leave-active-class="transition-all duration-200" leave-from-class="opacity-100" leave-to-class="opacity-0">
            <div v-if="showReactivateModal" class="fixed inset-0 z-[200] flex items-center justify-center bg-black/40 p-4" @click.self="showReactivateModal = false">
                <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-2xl">
                    <div class="flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50">
                        <RotateCcw class="h-6 w-6 text-emerald-500" />
                    </div>
                    <h3 class="mt-3 text-lg font-bold text-gray-900">Reactivate Card</h3>
                    <p class="mt-1 text-sm text-gray-500">Reactivate this card to start using it again.</p>
                    <p class="mt-3 text-xs font-mono font-bold text-gray-700">{{ targetCard ? maskCard(targetCard.card_number) : '' }}</p>
                    <div class="mt-5 flex gap-3">
                        <button type="button" class="flex-1 rounded-lg border border-gray-200 py-2.5 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-50" @click="showReactivateModal = false">Cancel</button>
                        <button type="button" class="flex-1 rounded-lg bg-emerald-500 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-emerald-600" @click="confirmReactivate">Reactivate</button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>