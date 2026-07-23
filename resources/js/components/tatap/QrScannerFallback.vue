<script setup lang="ts">
import { Upload, Keyboard } from '@lucide/vue';
import { ref } from 'vue';

const emit = defineEmits<{
    detected: [value: string];
}>();

const activeTab = ref<'manual' | 'upload'>('manual');
const manualInput = ref('');
const uploadError = ref('');
const isProcessing = ref(false);

async function handleManualSubmit() {
    const trimmed = manualInput.value.trim();

    if (trimmed.length === 0) {
        return;
}

    emit('detected', trimmed);
    manualInput.value = '';
}

async function handleFileUpload(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    if (!file) {
        return;
}

    isProcessing.value = true;
    uploadError.value = '';

    try {
        const { Html5Qrcode } = await import('html5-qrcode');
        const scanner = new Html5Qrcode('tatap-upload-scanner');

        try {
            const result = await scanner.scanFile(file, true);
            emit('detected', result);
        } catch {
            uploadError.value = 'Could not detect a QR code in this image. Please try another.';
        } finally {
            try {
                scanner.clear();
            } catch {
                // Ignore
            }
        }
    } catch {
        uploadError.value = 'Scanner module failed to load. Please try manual input.';
    } finally {
        isProcessing.value = false;
        input.value = '';
    }
}
</script>

<template>
    <div class="w-full animate-scale-in">
        <div class="mb-6 flex overflow-hidden rounded-xl bg-white/10 p-1">
            <button
                type="button"
                class="flex flex-1 items-center justify-center gap-2 rounded-lg py-2.5 text-sm font-medium transition-all duration-300"
                :class="[
                    activeTab === 'manual'
                        ? 'bg-white text-[#10B981]'
                        : 'text-white/60 hover:text-white/80',
                ]"
                @click="activeTab = 'manual'"
            >
                <Keyboard class="h-4 w-4" />
                Manual Input
            </button>
            <button
                type="button"
                class="flex flex-1 items-center justify-center gap-2 rounded-lg py-2.5 text-sm font-medium transition-all duration-300"
                :class="[
                    activeTab === 'upload'
                        ? 'bg-white text-[#10B981]'
                        : 'text-white/60 hover:text-white/80',
                ]"
                @click="activeTab = 'upload'"
            >
                <Upload class="h-4 w-4" />
                Image Upload
            </button>
        </div>

        <div v-if="activeTab === 'manual'" class="space-y-4">
            <div>
                <input
                    v-model="manualInput"
                    type="text"
                    placeholder="Paste or type QR code content"
                    class="w-full rounded-xl border-2 border-white/20 bg-white/10 px-4 py-3.5 text-sm text-white placeholder-white/40 backdrop-blur-sm transition-colors focus:border-[#34D399] focus:outline-none"
                    @keydown.enter="handleManualSubmit"
                />
            </div>
            <button
                type="button"
                class="w-full rounded-xl bg-[#34D399] py-3.5 text-sm font-semibold text-white transition-all duration-200 hover:bg-[#27AE60] active:scale-[0.98]"
                :class="manualInput.trim().length === 0 ? 'opacity-50' : ''"
                :disabled="manualInput.trim().length === 0"
                @click="handleManualSubmit"
            >
                Submit QR Content
            </button>
        </div>

        <div v-else class="space-y-4">
            <label
                class="flex cursor-pointer flex-col items-center gap-3 rounded-xl border-2 border-dashed border-white/20 bg-white/5 p-8 transition-colors hover:border-white/40 hover:bg-white/10"
            >
                <Upload class="h-8 w-8 text-white/40" />
                <div class="text-center">
                    <p class="text-sm font-medium text-white/80">
                        Tap to upload QR image
                    </p>
                    <p class="mt-1 text-xs text-white/40">
                        JPG, PNG, or WEBP
                    </p>
                </div>
                <input
                    type="file"
                    accept="image/*"
                    class="hidden"
                    :disabled="isProcessing"
                    @change="handleFileUpload"
                />
            </label>

            <div
                v-if="isProcessing"
                class="flex items-center justify-center gap-2 py-4"
            >
                <div class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white" />
                <span class="text-sm text-white/60">Processing image...</span>
            </div>

            <p
                v-if="uploadError"
                class="rounded-lg bg-red-500/20 p-3 text-center text-xs text-red-300"
            >
                {{ uploadError }}
            </p>

            <div :id="'tatap-upload-scanner'" class="hidden" />
        </div>
    </div>
</template>
