<script setup lang="ts">
import { Check } from '@lucide/vue';
import type { Channel } from '@/types/tatap';

defineProps<{
    channels: Channel[];
    selected: Channel | null;
}>();

const emit = defineEmits<{
    select: [channel: Channel];
}>();
</script>

<template>
    <div class="space-y-3">
        <button
            v-for="channel in channels"
            :key="channel.id"
            type="button"
            class="group flex w-full items-center gap-4 rounded-xl border-2 p-4 transition-all duration-300 ease-[cubic-bezier(0.25,1,0.5,1)]"
            :class="[
                selected?.id === channel.id
                    ? 'border-[#10B981] bg-[#10B981]/5 shadow-[0_2px_12px_rgba(16,185,129,0.1)]'
                    : 'border-gray-100 bg-white hover:border-gray-200 hover:bg-gray-50',
            ]"
            @click="emit('select', channel)"
        >
            <div
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl text-lg font-bold text-white shadow-md"
                :style="{ background: channel.gradient }"
            >
                {{ channel.icon }}
            </div>

            <div class="min-w-0 flex-1 text-left">
                <p
                    class="text-sm font-semibold transition-colors"
                    :class="selected?.id === channel.id ? 'text-[#10B981]' : 'text-[#1C1C1E]'"
                >
                    {{ channel.name }}
                </p>
                <p class="mt-0.5 text-xs text-gray-400">
                    Manual transfer
                </p>
            </div>

            <div
                class="flex h-6 w-6 items-center justify-center rounded-full transition-all duration-200"
                :class="[
                    selected?.id === channel.id
                        ? 'bg-[#10B981] text-white'
                        : 'border-2 border-gray-200 group-hover:border-gray-300',
                ]"
            >
                <Check
                    v-if="selected?.id === channel.id"
                    class="h-3.5 w-3.5"
                />
            </div>
        </button>
    </div>
</template>
