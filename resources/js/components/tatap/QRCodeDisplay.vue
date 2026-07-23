<script setup lang="ts">
import QrcodeVue from 'qrcode.vue';
import { computed } from 'vue';
import { useTatap } from '@/composables/useTatap';

const { getQrPayload } = useTatap();

const qrValue = computed(() => getQrPayload());
</script>

<template>
    <div class="flex flex-col items-center gap-3 rounded-2xl bg-white p-5 shadow-[0_2px_12px_rgba(0,0,0,0.06)]">
        <p class="text-sm font-semibold text-[#1C1C1E]">
            Receive
        </p>

        <div
            class="flex items-center justify-center rounded-xl border-2 border-dashed border-gray-200 bg-gray-50 p-4"
        >
            <QrcodeVue
                :value="qrValue"
                :size="160"
                level="H"
                render-as="svg"
                foreground="#1C1C1E"
                background="transparent"
            />
        </div>

        <p class="text-center text-xs text-gray-400">
            Have the sender scan this QR code
        </p>
    </div>
</template>
