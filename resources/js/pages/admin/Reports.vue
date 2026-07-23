<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { FileText, Download, Printer, RefreshCw, ChevronDown, Search } from '@lucide/vue';
import { ref, computed } from 'vue';

interface UserCashIn {
    user_id: number;
    tatap_id: string;
    name: string;
    total_cash_in: number;
    net_worth: number;
}

const props = defineProps<{
    reports: Array<{
        period: string;
        total_wallet_balance: number;
        net_worth: number;
        total_users: number;
        generated_at: string;
    }>;
    cash_in_by_month: Record<string, UserCashIn[]>;
    current_period: string;
    current_period_generated: boolean;
}>();

const generating = ref(false);
const selectedPeriod = ref('');
const searchQuery = ref('');

const selectedData = computed<UserCashIn[]>(() => {
    if (!selectedPeriod.value) return [];
    return props.cash_in_by_month[selectedPeriod.value] ?? [];
});

const filteredData = computed(() => {
    const data = selectedData.value;
    if (!searchQuery.value.trim()) return data;
    const q = searchQuery.value.toLowerCase();
    return data.filter(u =>
        u.name.toLowerCase().includes(q) ||
        u.tatap_id.toLowerCase().includes(q) ||
        String(u.user_id).includes(q)
    );
});

const monthTotals = computed(() => {
    const data = selectedData.value;
    return {
        total_cash_in: data.reduce((s, u) => s + u.total_cash_in, 0),
        total_net_worth: data.reduce((s, u) => s + u.net_worth, 0),
    };
});

const monthOptions = computed(() =>
    props.reports.map(r => ({
        value: r.period,
        label: new Date(r.period + '-01').toLocaleDateString('en-PH', { month: 'long', year: 'numeric' }),
    }))
);

function generateReport() {
    generating.value = true;
    router.post('/06062001djc/ceo/admin/generate-report', {}, {
        preserveScroll: true,
        preserveState: false,
        onFinish: () => { generating.value = false; },
    });
}

function printReport(period: string) {
    window.open(`/06062001djc/ceo/admin/reports/${period}/print`, '_blank');
}

function downloadPdf(period: string) {
    const w = window.open(`/06062001djc/ceo/admin/reports/${period}/print`, '_blank');
    if (w) {
        w.onload = () => w.print();
    }
}

function formatCurrency(n: number): string {
    return `₱${n.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}
</script>

<template>
    <Head title="Reports" />

    <div class="p-6 space-y-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Reports</h1>
                <p class="text-sm text-gray-500 mt-0.5">Monthly financial snapshots</p>
            </div>
            <button @click="generateReport" :disabled="generating"
                class="flex items-center gap-1.5 rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700 disabled:opacity-50">
                <RefreshCw class="h-4 w-4" :class="{ 'animate-spin': generating }" />
                {{ generating ? 'Generating...' : 'Generate Report' }}
            </button>
        </div>

        <div v-if="reports.length === 0" class="flex flex-col items-center gap-4 rounded-xl border border-dashed border-gray-200 py-16">
            <FileText class="h-10 w-10 text-gray-300" />
            <p class="text-sm font-medium text-gray-500">No reports yet. Generate your first report.</p>
        </div>

        <template v-else>
            <div class="flex items-center gap-3">
                <div class="relative max-w-xs flex-1">
                    <select v-model="selectedPeriod"
                        class="w-full appearance-none rounded-lg border border-gray-200 bg-white py-2 pl-3 pr-10 text-sm font-medium text-gray-900 outline-none focus:border-teal-400 focus:ring-1 focus:ring-teal-400">
                        <option value="" disabled>Select a month</option>
                        <option v-for="opt in monthOptions" :key="opt.value" :value="opt.value">
                            {{ opt.label }}
                        </option>
                    </select>
                    <ChevronDown class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                </div>
                <div v-if="selectedPeriod" class="flex items-center gap-2">
                    <button @click="printReport(selectedPeriod)"
                        class="inline-flex items-center gap-1 rounded-lg border border-gray-200 px-3 py-2 text-xs font-medium text-gray-600 hover:bg-gray-50">
                        <Printer class="h-3.5 w-3.5" /> Print
                    </button>
                    <button @click="downloadPdf(selectedPeriod)"
                        class="inline-flex items-center gap-1 rounded-lg border border-gray-200 px-3 py-2 text-xs font-medium text-gray-600 hover:bg-gray-50">
                        <Download class="h-3.5 w-3.5" /> PDF
                    </button>
                </div>
            </div>

            <div v-if="!selectedPeriod" class="flex flex-col items-center gap-4 rounded-xl border border-dashed border-gray-200 py-16">
                <FileText class="h-10 w-10 text-gray-300" />
                <p class="text-sm font-medium text-gray-500">Select a month to view its report</p>
            </div>

            <div v-else-if="selectedData.length === 0" class="flex flex-col items-center gap-4 rounded-xl border border-dashed border-gray-200 py-16">
                <FileText class="h-10 w-10 text-gray-300" />
                <p class="text-sm font-medium text-gray-500">No cash-in activity for {{ selectedPeriod }}</p>
            </div>

            <div v-else class="space-y-4">
                <div class="flex items-center justify-between">
                    <div class="relative max-w-xs">
                        <Search class="absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-gray-400" />
                        <input v-model="searchQuery" type="text" placeholder="Search users..."
                            class="w-full rounded-lg border border-gray-200 py-1.5 pl-8 pr-3 text-xs outline-none focus:border-teal-400" />
                    </div>
                    <div class="flex items-center gap-4 text-xs text-gray-500">
                        <span>Total Cash-In: <strong class="text-gray-900">{{ formatCurrency(monthTotals.total_cash_in) }}</strong></span>
                        <span>Net Worth: <strong class="text-gray-900">{{ formatCurrency(monthTotals.total_net_worth) }}</strong></span>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-xl border border-gray-200">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 text-xs font-medium uppercase text-gray-500">
                            <tr>
                                <th class="px-4 py-3">User ID</th>
                                <th class="px-4 py-3">TTP</th>
                                <th class="px-4 py-3">Name</th>
                                <th class="px-4 py-3 text-right">Total Amount Cash-In</th>
                                <th class="px-4 py-3 text-right">Networth</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="u in filteredData" :key="u.user_id" class="text-gray-500 hover:bg-gray-50">
                                <td class="px-4 py-2.5 font-mono text-xs text-gray-400">{{ u.user_id }}</td>
                                <td class="px-4 py-2.5 font-mono text-xs text-gray-500">{{ u.tatap_id }}</td>
                                <td class="px-4 py-2.5 font-medium text-gray-900">{{ u.name }}</td>
                                <td class="px-4 py-2.5 text-right font-semibold text-gray-900">{{ formatCurrency(u.total_cash_in) }}</td>
                                <td class="px-4 py-2.5 text-right font-semibold text-emerald-600">{{ formatCurrency(u.net_worth) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </template>
    </div>
</template>
