<script setup lang="ts">
withDefaults(
    defineProps<{
        size?: 'sm' | 'lg';
        animated?: boolean;
    }>(),
    {
        size: 'lg',
        animated: true,
    },
);
</script>

<template>
    <div
        class="flex flex-col items-center gap-3"
        :class="[
            animated ? 'animate-logo-reveal' : '',
            size === 'lg' ? 'gap-4' : 'gap-2',
        ]"
    >
        <div
            class="relative flex items-center justify-center rounded-2xl bg-[#10B981] shadow-[0_8px_32px_rgba(16,185,129,0.35)]"
            :class="[
                size === 'lg' ? 'h-20 w-20' : 'h-10 w-10',
                animated ? 'animate-logo-float' : '',
            ]"
        >
            <svg
                :class="size === 'lg' ? 'h-10 w-10' : 'h-5 w-5'"
                viewBox="0 0 40 40"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
            >
                <path
                    d="M20 4C11.163 4 4 11.163 4 20C4 28.837 11.163 36 20 36C28.837 36 36 28.837 36 20C36 11.163 28.837 4 20 4ZM20 8C26.627 8 32 13.373 32 20C32 26.627 26.627 32 20 32C13.373 32 8 26.627 8 20C8 13.373 13.373 8 20 8Z"
                    fill="white"
                    fill-opacity="0.3"
                />
                <path
                    d="M14 14L26 14C27.105 14 28 14.895 28 16L28 24C28 25.105 27.105 26 26 26L14 26C12.895 26 12 25.105 12 24L12 16C12 14.895 12.895 14 14 14Z"
                    fill="white"
                />
                <path
                    d="M17 20L23 20"
                    stroke="#10B981"
                    stroke-width="2"
                    stroke-linecap="round"
                />
            </svg>
        </div>

        <div
            v-if="size === 'lg'"
            class="text-center"
        >
            <h1 class="text-2xl font-bold tracking-tight text-[#1C1C1E]">
                Tatap
            </h1>
            <p class="mt-1 text-sm text-[#8E8E93]">
                Cashless Micro-Payments
            </p>
        </div>
    </div>
</template>
