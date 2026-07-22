<script setup lang="ts">
import { useTatap } from '@/composables/useTatap';

const { state, formatCurrency } = useTatap();
</script>

<template>
    <div
        class="relative overflow-hidden rounded-3xl p-6 shadow-[0_8px_32px_rgba(16,185,129,0.3)]"
        style="background: linear-gradient(135deg, #10B981 0%, #063D3C 100%)"
    >
        <div class="pointer-events-none absolute inset-0 opacity-[0.07]">
            <svg width="100%" height="100%" viewBox="0 0 400 250">
                <circle cx="350" cy="50" r="120" fill="white" />
                <circle cx="300" cy="200" r="80" fill="white" />
                <circle cx="50" cy="220" r="60" fill="white" />
            </svg>
        </div>

        <div class="relative z-10">
            <div class="mb-6 flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium tracking-wide text-white/70">
                        Tatap Wallet
                    </p>
                    <h1 class="mt-0.5 text-xl font-bold tracking-tight text-white">
                        Tatap
                    </h1>
                </div>
                <div
                    class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 backdrop-blur-sm"
                >
                    <svg
                        class="h-5 w-5 text-white"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5z"
                        />
                    </svg>
                </div>
            </div>

            <div class="mb-4">
                <p class="text-xs font-medium tracking-wider text-white/50 uppercase">
                    Available Balance
                </p>
                <p class="mt-1 text-2xl font-bold tracking-tight text-white sm:text-4xl">
                    {{ formatCurrency(state.balance) }}
                </p>
            </div>

            <div class="flex items-center gap-3 border-t border-white/10 pt-4">
                <div class="flex h-8 w-8 items-center justify-center rounded-full bg-white/15">
                    <svg
                        class="h-4 w-4 text-white"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"
                        />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-white">
                        {{ state.userProfile.name }}
                    </p>
                    <p class="text-xs text-white/60">
                        {{ state.userProfile.id }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
