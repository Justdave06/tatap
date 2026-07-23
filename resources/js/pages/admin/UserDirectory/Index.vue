<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ShieldCheck, ShieldX, Search, ChevronLeft, ChevronRight, Ban, CheckCircle, Trash2, PauseCircle } from '@lucide/vue';
import { ref, computed } from 'vue';

interface UserRow {
    id: number;
    name: string;
    email: string;
    tatap_id: string | null;
    balance: number;
    is_admin: boolean;
    account_status: string;
    is_blocked: boolean;
    created_at: string;
}

interface PaginatedData {
    data: UserRow[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
}

const props = defineProps<{
    users: PaginatedData;
}>();

const searchQuery = ref('');
const togglingId = ref<number | null>(null);
const actionId = ref<number | null>(null);
const showDeleteModal = ref(false);
const deleteTargetId = ref<number | null>(null);

const allUsers = computed(() => {
    const raw = props.users?.data;

    return Array.isArray(raw) ? raw : [];
});

const filteredUsers = computed(() => {
    const list = allUsers.value;

    if (!searchQuery.value.trim()) {
return list;
}

    const q = searchQuery.value.toLowerCase();

    return list.filter(
        (u) =>
            u.name.toLowerCase().includes(q) ||
            u.email.toLowerCase().includes(q) ||
            (u.tatap_id && u.tatap_id.toLowerCase().includes(q)),
    );
});

function goToPage(page: number) {
    router.get('/06062001djc/ceo/admin/users', { page }, { preserveState: true, preserveScroll: true });
}

function toggleAdmin(user: UserRow) {
    togglingId.value = user.id;
    router.post(`/06062001djc/ceo/admin/users/${user.id}/toggle-admin`, {}, {
        preserveScroll: true,
        onFinish: () => { togglingId.value = null; },
    });
}

function doAction(userId: number, action: string) {
    actionId.value = userId;
    const methods: Record<string, string> = { block: 'post', unblock: 'post', hold: 'post', release: 'post' };
    router[methods[action] as 'post'](`/06062001djc/ceo/admin/users/${userId}/${action}`, {}, {
        preserveScroll: true,
        onFinish: () => { actionId.value = null; },
    });
}

function confirmDelete(id: number) {
    deleteTargetId.value = id;
    showDeleteModal.value = true;
}

function executeDelete() {
    if (deleteTargetId.value === null) return;
    actionId.value = deleteTargetId.value;
    showDeleteModal.value = false;
    router.delete(`/06062001djc/ceo/admin/users/${deleteTargetId.value}`, {
        preserveScroll: true,
        onFinish: () => { actionId.value = null; deleteTargetId.value = null; },
    });
}

function formatCurrency(n: number): string {
    return `₱${n.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}
</script>

<template>
    <Head title="User Directory" />

    <div class="flex flex-col gap-6 p-6">
        <div class="flex flex-col gap-1">
            <h1 class="text-2xl font-bold text-gray-900">User Directory</h1>
            <p class="text-sm text-gray-500">{{ users.total }} registered {{ users.total === 1 ? 'user' : 'users' }}</p>
        </div>

        <div class="relative max-w-sm">
            <Search class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
            <input
                v-model="searchQuery"
                type="text"
                placeholder="Search users..."
                class="w-full rounded-lg border border-gray-200 py-2 pl-9 pr-3 text-sm outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500"
            />
        </div>

        <div v-if="filteredUsers.length === 0" class="flex flex-col items-center gap-3 py-16 text-gray-400">
            <p class="text-sm font-medium">No users found</p>
        </div>

        <div v-else class="space-y-4">
            <div class="overflow-x-auto rounded-xl border border-gray-200">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs font-medium uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">ID</th>
                            <th class="px-4 py-3">Name</th>
                            <th class="px-4 py-3">Email</th>
                            <th class="px-4 py-3">Tatap ID</th>
                            <th class="px-4 py-3 text-right">Balance</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-center">Admin</th>
                            <th class="px-4 py-3 text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr
                            v-for="user in filteredUsers"
                            :key="user.id"
                            class="transition-colors hover:bg-gray-50/50"
                        >
                            <td class="px-4 py-3 font-mono text-xs text-gray-400">{{ user.id }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ user.name }}</td>
                            <td class="px-4 py-3 text-gray-500">{{ user.email }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-400">{{ user.tatap_id || '—' }}</td>
                            <td class="px-4 py-3 text-right font-semibold text-gray-900">{{ formatCurrency(user.balance) }}</td>
                            <td class="px-4 py-3 text-center">
                                <span v-if="user.is_blocked" class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-medium text-red-600">
                                    <Ban class="h-3 w-3" /> Blocked
                                </span>
                                <span v-else-if="user.account_status === 'on_hold'" class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-600">
                                    <PauseCircle class="h-3 w-3" /> On Hold
                                </span>
                                <span v-else class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-600">
                                    <CheckCircle class="h-3 w-3" /> Active
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span v-if="user.is_admin" class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-600">
                                    <ShieldCheck class="h-3 w-3" /> Admin
                                </span>
                                <span v-else class="text-xs text-gray-400">User</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                    <button type="button" class="inline-flex items-center gap-1 rounded-lg border border-blue-200 px-2.5 py-1 text-[10px] font-medium text-blue-600 transition-colors hover:bg-blue-50 disabled:opacity-50" :disabled="togglingId === user.id || actionId === user.id" @click="toggleAdmin(user)">
                                        <div v-if="togglingId === user.id" class="h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent" />
                                        <ShieldX v-else-if="user.is_admin" class="h-3 w-3" />
                                        <ShieldCheck v-else class="h-3 w-3" />
                                        {{ togglingId === user.id ? '...' : user.is_admin ? 'Demote' : 'Promote' }}
                                    </button>
                                    <button v-if="!user.is_blocked && user.account_status !== 'on_hold'" type="button" class="inline-flex items-center gap-1 rounded-lg border border-amber-200 px-2.5 py-1 text-[10px] font-medium text-amber-600 transition-colors hover:bg-amber-50 disabled:opacity-50" :disabled="actionId === user.id" @click="doAction(user.id, 'hold')">
                                        <PauseCircle class="h-3 w-3" /> Hold
                                    </button>
                                    <button v-if="user.account_status === 'on_hold' && !user.is_blocked" type="button" class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 px-2.5 py-1 text-[10px] font-medium text-emerald-600 transition-colors hover:bg-emerald-50 disabled:opacity-50" :disabled="actionId === user.id" @click="doAction(user.id, 'release')">
                                        <CheckCircle class="h-3 w-3" /> Release
                                    </button>
                                    <button v-if="!user.is_blocked" type="button" class="inline-flex items-center gap-1 rounded-lg border border-red-200 px-2.5 py-1 text-[10px] font-medium text-red-600 transition-colors hover:bg-red-50 disabled:opacity-50" :disabled="actionId === user.id" @click="doAction(user.id, 'block')">
                                        <Ban class="h-3 w-3" /> Block
                                    </button>
                                    <button v-if="user.is_blocked" type="button" class="inline-flex items-center gap-1 rounded-lg border border-emerald-200 px-2.5 py-1 text-[10px] font-medium text-emerald-600 transition-colors hover:bg-emerald-50 disabled:opacity-50" :disabled="actionId === user.id" @click="doAction(user.id, 'unblock')">
                                        <CheckCircle class="h-3 w-3" /> Unblock
                                    </button>
                                    <button type="button" class="inline-flex items-center gap-1 rounded-lg border border-gray-200 px-2.5 py-1 text-[10px] font-medium text-gray-600 transition-colors hover:bg-red-50 hover:border-red-200 hover:text-red-600 disabled:opacity-50" :disabled="actionId === user.id" @click="confirmDelete(user.id)">
                                        <Trash2 class="h-3 w-3" /> Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="users.last_page > 1" class="flex items-center justify-between">
                <p class="text-sm text-gray-500">
                    Showing {{ users.from }}–{{ users.to }} of {{ users.total }}
                </p>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        :disabled="users.current_page <= 1"
                        class="inline-flex items-center gap-1 rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-600 transition-colors hover:bg-gray-50 disabled:opacity-40"
                        @click="goToPage(users.current_page - 1)"
                    >
                        <ChevronLeft class="h-3.5 w-3.5" />
                        Prev
                    </button>
                    <span class="text-xs text-gray-500">{{ users.current_page }} / {{ users.last_page }}</span>
                    <button
                        type="button"
                        :disabled="users.current_page >= users.last_page"
                        class="inline-flex items-center gap-1 rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-600 transition-colors hover:bg-gray-50 disabled:opacity-40"
                        @click="goToPage(users.current_page + 1)"
                    >
                        Next
                        <ChevronRight class="h-3.5 w-3.5" />
                    </button>
                </div>
            </div>
        </div>
    </div>

    <Teleport to="body">
        <Transition enter-active-class="transition-all duration-200" enter-from-class="opacity-0" enter-to-class="opacity-100" leave-active-class="transition-all duration-200" leave-from-class="opacity-100" leave-to-class="opacity-0">
            <div v-if="showDeleteModal" class="fixed inset-0 z-[200] flex items-center justify-center bg-black/40 p-4" @click.self="showDeleteModal = false">
                <div class="w-full max-w-sm rounded-xl bg-white p-6 shadow-2xl">
                    <h3 class="text-lg font-bold text-gray-900">Delete User</h3>
                    <p class="mt-1 text-sm text-gray-500">This action cannot be undone. Are you sure?</p>
                    <div class="mt-5 flex gap-3">
                        <button type="button" class="flex-1 rounded-lg border border-gray-200 py-2.5 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-50" @click="showDeleteModal = false">Cancel</button>
                        <button type="button" class="flex-1 rounded-lg bg-red-500 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-red-600" @click="executeDelete">Delete</button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
