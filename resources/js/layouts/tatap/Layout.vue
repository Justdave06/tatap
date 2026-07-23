<script setup lang="ts">
import { usePage, router } from '@inertiajs/vue3';
import {
    ShieldCheck,
    Wallet,
    Clock,
    User,
} from '@lucide/vue';
import { computed } from 'vue';

const page = usePage();

const currentPath = computed(() => page.url);

const basePath = '/tatap';

const isAdmin = computed(() => !!(page.props.auth?.user as Record<string, unknown> | null)?.is_admin);

const tabs = computed(() => {
    const items = [
        { name: 'Wallet', path: basePath, icon: Wallet },
    ];

    if (isAdmin.value) {
        items.push({ name: 'Approval', path: `${basePath}/admin/cash-in`, icon: ShieldCheck });
    }

    items.push(
        { name: 'History', path: `${basePath}/history`, icon: Clock },
        { name: 'Profile', path: `${basePath}/profile`, icon: User },
    );

    return items;
});

function isActive(path: string): boolean {
    if (path === basePath) {
        return currentPath.value === basePath;
    }

    return currentPath.value.startsWith(path);
}

function navigate(path: string) {
    router.visit(path, { preserveState: true, replace: true });
}
</script>

<template>
    <div class="mx-auto flex min-h-screen min-h-[100dvh] w-full max-w-[480px] flex-col bg-white pt-[env(safe-area-inset-top)]">
        <div class="flex-1 overflow-y-auto pb-28">
            <slot />
        </div>

        <nav
            class="fixed bottom-0 left-1/2 z-50 w-full max-w-[480px] -translate-x-1/2 border-t border-gray-100 bg-white/85 backdrop-blur-xl backdrop-saturate-150"
        >
            <div class="flex items-center justify-around py-2 pb-[max(0.5rem,env(safe-area-inset-bottom))]">
                <button
                    v-for="tab in tabs"
                    :key="tab.name"
                    type="button"
                    class="group relative flex flex-col items-center gap-0.5 px-3 py-1.5 transition-all duration-300 ease-[cubic-bezier(0.25,1,0.5,1)]"
                    @click="navigate(tab.path)"
                >
                    <div
                        class="relative flex h-8 items-center justify-center rounded-xl transition-all duration-300 ease-[cubic-bezier(0.25,1,0.5,1)]"
                        :class="[
                            isActive(tab.path)
                                ? 'scale-110 text-tatap'
                                : 'scale-100 text-gray-400 group-hover:text-gray-500',
                        ]"
                    >
                        <component
                            :is="tab.icon"
                            class="h-6 w-6 transition-colors duration-300"
                            :stroke-width="isActive(tab.path) ? 2.2 : 1.8"
                        />
                    </div>
                    <span
                        class="text-[10px] font-medium transition-all duration-300 ease-[cubic-bezier(0.25,1,0.5,1)]"
                        :class="[
                            isActive(tab.path)
                                ? 'text-tatap font-semibold'
                                : 'text-gray-400',
                        ]"
                    >
                        {{ tab.name }}
                    </span>
                    <div
                        v-if="isActive(tab.path)"
                        class="absolute -top-0.5 left-1/2 h-0.5 w-5 -translate-x-1/2 rounded-full bg-tatap"
                    />
                </button>
            </div>
        </nav>
    </div>
</template>
