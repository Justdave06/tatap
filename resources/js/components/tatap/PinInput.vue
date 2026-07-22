<script setup lang="ts">
import { nextTick, onMounted, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        length?: number;
        modelValue?: string;
        disabled?: boolean;
    }>(),
    {
        length: 4,
        modelValue: '',
        disabled: false,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string];
    complete: [value: string];
}>();

const digits = ref<string[]>(Array(props.length).fill(''));
const shake = ref(false);
const hiddenInputRef = ref<HTMLInputElement | null>(null);
const rootEl = ref<HTMLDivElement | null>(null);

watch(
    () => props.modelValue,
    (val) => {
        const arr = val.split('').slice(0, props.length);
        digits.value = [...arr, ...Array(props.length - arr.length).fill('')];
    },
    { immediate: true },
);

function handleKey(key: string) {
    if (props.disabled) {
return;
}

    const emptyIndex = digits.value.findIndex((d) => d === '');

    if (emptyIndex === -1) {
return;
}

    const newDigits = [...digits.value];
    newDigits[emptyIndex] = key;
    digits.value = newDigits;

    const pin = newDigits.join('');
    emit('update:modelValue', pin);

    if (pin.length === props.length && !pin.includes('')) {
        emit('complete', pin);
    }
}

function handleBackspace() {
    if (props.disabled) {
return;
}

    const lastFilled = digits.value.findLastIndex((d) => d !== '');

    if (lastFilled === -1) {
return;
}

    const newDigits = [...digits.value];
    newDigits[lastFilled] = '';
    digits.value = newDigits;
    emit('update:modelValue', newDigits.join(''));
}

function handleClear() {
    if (props.disabled) {
return;
}

    digits.value = Array(props.length).fill('');
    emit('update:modelValue', '');
}

function triggerShake() {
    shake.value = true;
    setTimeout(() => {
        shake.value = false;
        handleClear();
    }, 500);
}

onMounted(() => {
    setTimeout(() => hiddenInputRef.value?.focus(), 100);
});

defineExpose({ triggerShake, focus: () => hiddenInputRef.value?.focus() });

function handleKeyDown(e: KeyboardEvent) {
    if (e.key === 'Backspace') {
        e.preventDefault();
        handleBackspace();

        return;
    }

    if (/^\d$/.test(e.key)) {
        e.preventDefault();
        handleKey(e.key);
    }
}

function onBlur(e: FocusEvent) {
    const target = e.relatedTarget as HTMLElement | null;

    if (target && rootEl.value && !rootEl.value.contains(target)) {
        return;
    }

    nextTick(() => {
        if (!hiddenInputRef.value?.matches(':focus')) {
            hiddenInputRef.value?.focus();
        }
    });
}
</script>

<template>
    <div ref="rootEl" class="flex flex-col items-center gap-6">
        <!-- Hidden input for keyboard access -->
        <input
            ref="hiddenInputRef"
            type="text"
            inputmode="numeric"
            pattern="[0-9]*"
            autocomplete="one-time-code"
            class="sr-only"
            :disabled="disabled"
            @keydown="handleKeyDown"
            @blur="onBlur"
        />

        <!-- PIN dots display -->
        <button
            type="button"
            class="flex items-center gap-4"
            :class="{ 'animate-shake': shake }"
            @mousedown.prevent
        >
            <div
                v-for="(digit, index) in digits"
                :key="index"
                class="flex h-14 w-14 items-center justify-center rounded-full border-2 transition-all duration-200 sm:h-16 sm:w-16"
                :class="[
                    digit
                        ? 'border-[#10B981] bg-[#10B981]/5'
                        : index === digits.findIndex((d) => d === '') && !shake
                            ? 'border-[#10B981] bg-white'
                            : 'border-gray-200 bg-white',
                    shake ? 'border-red-400 bg-red-50' : '',
                ]"
            >
                <div
                    v-if="digit"
                    class="h-4 w-4 rounded-full bg-[#10B981] transition-all duration-200"
                    :class="shake ? 'bg-red-400' : ''"
                />
                <div
                    v-else-if="index === digits.findIndex((d) => d === '') && !shake"
                    class="h-4 w-4 rounded-full bg-[#10B981]/30 animate-pulse"
                />
            </div>
        </button>

        <!-- Numeric keypad -->
        <div class="grid w-full max-w-[280px] grid-cols-3 gap-3">
            <template v-for="row in [['1','2','3'],['4','5','6'],['7','8','9']]" :key="row.join('')">
                <button
                    v-for="key in row"
                    :key="key"
                    type="button"
                    class="flex h-14 items-center justify-center rounded-2xl bg-gray-100 text-xl font-semibold text-[#1C1C1E] transition-all duration-150 ease-[cubic-bezier(0.25,1,0.5,1)] select-none hover:bg-gray-200 active:scale-95 active:bg-gray-300 disabled:opacity-40 sm:h-16"
                    :disabled="disabled"
                    @mousedown.prevent
                    @click="handleKey(key)"
                >
                    {{ key }}
                </button>
            </template>

            <!-- Bottom row: Clear, 0, Backspace -->
            <button
                type="button"
                class="flex h-14 items-center justify-center rounded-2xl bg-red-50 text-sm font-semibold text-red-500 transition-all duration-150 select-none hover:bg-red-100 active:scale-95 active:bg-red-200 sm:h-16"
                :disabled="disabled"
                @mousedown.prevent
                @click="handleClear"
            >
                Clear
            </button>
            <button
                type="button"
                class="flex h-14 items-center justify-center rounded-2xl bg-gray-100 text-xl font-semibold text-[#1C1C1E] transition-all duration-150 ease-[cubic-bezier(0.25,1,0.5,1)] select-none hover:bg-gray-200 active:scale-95 active:bg-gray-300 disabled:opacity-40 sm:h-16"
                :disabled="disabled"
                @mousedown.prevent
                @click="handleKey('0')"
            >
                0
            </button>
            <button
                type="button"
                class="flex h-14 items-center justify-center rounded-2xl bg-gray-100 text-[#1C1C1E] transition-all duration-150 hover:bg-gray-200 active:scale-95 active:bg-gray-300 select-none sm:h-16"
                :disabled="disabled"
                @mousedown.prevent
                @click="handleBackspace"
            >
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9.75L14.25 12m0 0l2.25 2.25M14.25 12l2.25-2.25M14.25 12L12 14.25m-2.58 4.92l-6.374-6.375a1.125 1.125 0 010-1.59L9.42 4.83c.21-.211.497-.33.795-.33H19.5a2.25 2.25 0 012.25 2.25v10.5a2.25 2.25 0 01-2.25 2.25h-9.284c-.298 0-.585-.119-.795-.33z" />
                </svg>
            </button>
        </div>
    </div>
</template>

<style scoped>
@keyframes shake {
    0%, 100% { transform: translateX(0); }
    10%, 30%, 50%, 70%, 90% { transform: translateX(-4px); }
    20%, 40%, 60%, 80% { transform: translateX(4px); }
}

.animate-shake {
    animation: shake 0.5s ease-in-out;
}
</style>
