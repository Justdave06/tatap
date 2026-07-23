<script setup lang="ts">
import { RotateCw } from '@lucide/vue';
import QrcodeVue from 'qrcode.vue';
import { ref, computed } from 'vue';
import { useTatap } from '@/composables/useTatap';

const { getQrPayload, userId, userName } = useTatap();

const qrValue = computed(() => getQrPayload());
const flipped = ref(false);
const stage = ref<'idle' | 'shrink' | 'grow'>('idle');

function handleFlip() {
    if (stage.value !== 'idle') {
return;
}

    stage.value = 'shrink';
    setTimeout(() => {
        flipped.value = !flipped.value;
        stage.value = 'grow';
        setTimeout(() => {
            stage.value = 'idle';
        }, 250);
    }, 250);
}
</script>

<template>
    <div class="w-full max-w-sm mx-auto">
        <!-- Flip Button -->
        <div class="mb-3 flex justify-center">
            <button
                type="button"
                class="inline-flex items-center gap-1.5 rounded-full bg-white px-4 py-2 text-xs font-medium text-gray-500 shadow-[0_2px_8px_rgba(0,0,0,0.06)] transition-all duration-200 hover:bg-gray-50 hover:text-[#10B981] active:scale-95"
                @click="handleFlip"
            >
                <RotateCw class="h-3.5 w-3.5 transition-transform duration-300" :class="flipped ? 'rotate-180' : ''" />
                {{ flipped ? 'View Front' : 'Flip to Back' }}
            </button>
        </div>

        <!-- Card -->
        <div
            class="relative w-full aspect-[1.586/1] rounded-2xl overflow-hidden shadow-[0_8px_32px_rgba(16,185,129,0.35)]"
            :class="{
                'card-shrink': stage === 'shrink',
                'card-grow': stage === 'grow',
            }"
        >
            <!-- FRONT -->
            <div v-if="!flipped" class="absolute inset-0 bg-gradient-to-br from-[#10B981] via-[#059669] to-[#047857] flex flex-col justify-between p-5">
                <div class="absolute -right-16 -top-16 h-48 w-48 rounded-full bg-white/[0.06]" />
                <div class="absolute -bottom-12 -left-12 h-36 w-36 rounded-full bg-white/[0.04]" />

                <div class="relative z-10 flex items-start justify-between">
                    <div class="chip">
                        <div class="chip-line" />
                        <div class="chip-line chip-line-2" />
                        <div class="chip-line chip-line-3" />
                    </div>
                    <p class="text-base font-extrabold tracking-tight text-white/90" style="font-family: Manrope, sans-serif">tatap</p>
                </div>

                <div class="relative z-10 flex items-center gap-4">
                    <div class="rounded-lg bg-white p-2 shadow-[0_2px_8px_rgba(0,0,0,0.15)]">
                        <QrcodeVue
                            :value="qrValue"
                            :size="64"
                            level="H"
                            render-as="svg"
                            foreground="#1C1C1E"
                            background="white"
                        />
                    </div>
                </div>

                <div class="relative z-10 flex items-end justify-between">
                    <p class="text-[9px] uppercase tracking-[0.2em] text-white/40">Cashless Payment</p>
                    <svg class="h-5 w-5 text-white/40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 18C10 14 10 10 6 6" />
                        <path d="M10 18C14 14 14 10 10 6" />
                        <path d="M14 18C18 14 18 10 14 6" />
                    </svg>
                </div>
            </div>

            <!-- BACK -->
            <div v-else class="absolute inset-0 bg-gradient-to-br from-[#047857] via-[#059669] to-[#10B981] flex flex-col justify-between p-5">
                <div class="absolute -right-12 -bottom-12 h-40 w-40 rounded-full bg-white/[0.05]" />
                <div class="absolute -top-16 -left-16 h-44 w-44 rounded-full bg-white/[0.04]" />

                <div class="relative z-10 h-10 w-[calc(100%+2.5rem)] -ml-5 bg-black/20" />

                <div class="relative z-10 space-y-3">
                    <div>
                        <p class="text-[9px] uppercase tracking-[0.2em] text-white/40">Card Holder</p>
                        <p class="mt-1 text-sm font-semibold uppercase tracking-wide">{{ userName }}</p>
                    </div>
                    <div>
                        <p class="text-[9px] uppercase tracking-[0.2em] text-white/40">Tatap ID</p>
                        <p class="mt-1 font-mono text-base font-bold tracking-wider">{{ userId }}</p>
                    </div>
                </div>

                <div class="relative z-10 flex items-end justify-between">
                    <p class="text-[9px] uppercase tracking-[0.2em] text-white/40">Valid indefinitely</p>
                    <p class="text-base font-extrabold tracking-tight text-white/90" style="font-family: Manrope, sans-serif">tatap</p>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.chip {
    width: 36px;
    height: 28px;
    border-radius: 6px;
    background: linear-gradient(135deg, #f5d77a 0%, #d4a843 30%, #f0d060 50%, #c99a2e 70%, #e8c84a 100%);
    box-shadow:
        inset 0 1px 2px rgba(255, 255, 255, 0.5),
        inset 0 -1px 2px rgba(0, 0, 0, 0.15),
        0 1px 3px rgba(0, 0, 0, 0.2);
    padding: 4px 3px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 3px;
}

.chip-line {
    height: 1px;
    background: rgba(160, 120, 30, 0.5);
    border-radius: 1px;
}

.chip-line-2 {
    width: 70%;
    margin-left: auto;
}

.chip-line-3 {
    width: 85%;
}

.card-shrink {
    animation: card-shrink 0.25s cubic-bezier(0.4, 0, 0.2, 1) forwards;
}

.card-grow {
    animation: card-grow 0.25s cubic-bezier(0.4, 0, 0.2, 1) forwards;
}

@keyframes card-shrink {
    0% {
        transform: perspective(800px) rotateY(0deg) scale(1);
        opacity: 1;
    }
    100% {
        transform: perspective(800px) rotateY(90deg) scale(0.9);
        opacity: 0.6;
    }
}

@keyframes card-grow {
    0% {
        transform: perspective(800px) rotateY(-90deg) scale(0.9);
        opacity: 0.6;
    }
    100% {
        transform: perspective(800px) rotateY(0deg) scale(1);
        opacity: 1;
    }
}

@media print {
    body * {
        visibility: hidden !important;
    }

    .relative.z-10,
    .relative.z-10 * {
        visibility: visible !important;
    }

    div[class*="aspect-"] {
        width: 85.6mm !important;
        height: 53.98mm !important;
        aspect-ratio: auto !important;
        border-radius: 3mm !important;
        box-shadow: none !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}
</style>
