<script setup lang="ts">
import { X } from '@lucide/vue';
import { Html5Qrcode } from 'html5-qrcode';
import { ref, onMounted, onBeforeUnmount } from 'vue';
import QrScannerFallback from './QrScannerFallback.vue';

const emit = defineEmits<{
    detected: [value: string];
    close: [];
}>();

const showScanner = ref(true);
const cameraError = ref(false);
const scanning = ref(false);
let html5QrcodeInstance: Html5Qrcode | null = null;

const SCANNER_ELEMENT_ID = 'tatap-qr-scanner';

async function startCamera() {
    try {
        const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
        stream.getTracks().forEach((t) => t.stop());
    } catch {
        cameraError.value = true;
        showScanner.value = false;

        return;
    }

    showScanner.value = true;
    scanning.value = true;

    await new Promise((r) => setTimeout(r, 100));

    try {
        html5QrcodeInstance = new Html5Qrcode(SCANNER_ELEMENT_ID);
        await html5QrcodeInstance.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 250, height: 250 } },
            (decodedText) => {
                emit('detected', decodedText);
                stopScanner();
            },
            () => {},
        );
    } catch {
        cameraError.value = true;
        showScanner.value = false;
        scanning.value = false;
    }
}

async function stopScanner() {
    scanning.value = false;

    if (html5QrcodeInstance) {
        try {
            if (html5QrcodeInstance.isScanning) {
                await html5QrcodeInstance.stop();
            }
        } catch {
            // Ignore stop errors
        }

        html5QrcodeInstance.clear();
        html5QrcodeInstance = null;
    }
}

function handleClose() {
    stopScanner();
    emit('close');
}

function handleFallbackDetected(value: string) {
    emit('detected', value);
}

onMounted(() => {
    startCamera();
});

onBeforeUnmount(() => {
    stopScanner();
});
</script>

<template>
    <div class="fixed inset-0 z-[100] flex flex-col bg-black/90 animate-fade-in">
        <div class="flex items-center justify-between p-4">
            <button
                type="button"
                class="flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-white backdrop-blur-sm transition-colors hover:bg-white/20"
                @click="handleClose"
            >
                <X class="h-5 w-5" />
            </button>
            <p class="text-sm font-medium text-white/80">
                Scan QR Code
            </p>
            <div class="w-10" />
        </div>

        <div class="relative mx-auto flex flex-1 w-full max-w-[360px] items-center justify-center px-6">
            <div
                v-if="showScanner && !cameraError"
                class="relative w-full overflow-hidden rounded-3xl"
            >
                <div :id="SCANNER_ELEMENT_ID" class="w-full" />

                <div v-if="scanning" class="pointer-events-none absolute inset-0 flex items-center justify-center">
                    <div class="relative h-[260px] w-[260px]">
                        <div class="absolute inset-0 rounded-2xl border-2 border-white/20" />

                        <svg class="absolute -left-1 -top-1 h-8 w-8 text-[#34D399]" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="3">
                            <path d="M2 8V4a2 2 0 012-2h4" stroke-linecap="round" />
                        </svg>
                        <svg class="absolute -right-1 -top-1 h-8 w-8 text-[#34D399]" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="3">
                            <path d="M30 8V4a2 2 0 00-2-2h-4" stroke-linecap="round" />
                        </svg>
                        <svg class="absolute -bottom-1 -left-1 h-8 w-8 text-[#34D399]" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="3">
                            <path d="M2 24v4a2 2 0 002 2h4" stroke-linecap="round" />
                        </svg>
                        <svg class="absolute -bottom-1 -right-1 h-8 w-8 text-[#34D399]" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="3">
                            <path d="M30 24v4a2 2 0 01-2 2h-4" stroke-linecap="round" />
                        </svg>

                        <div class="absolute inset-x-0 top-0 h-0.5 overflow-hidden">
                            <div class="animate-scan-sweep h-full w-full bg-[#34D399] shadow-[0_0_12px_rgba(52,211,153,0.8)]" />
                        </div>
                    </div>
                </div>
            </div>

            <QrScannerFallback
                v-else
                @detected="handleFallbackDetected"
            />
        </div>

        <div class="p-6 text-center">
            <p class="text-sm text-white/50">
                Position the QR code within the frame
            </p>
        </div>
    </div>
</template>
