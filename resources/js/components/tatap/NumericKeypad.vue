<script setup lang="ts">
const emit = defineEmits<{
    press: [key: string];
    clear: [];
    backspace: [];
}>();

const keys = [
    ['1', '2', '3'],
    ['4', '5', '6'],
    ['7', '8', '9'],
    ['.', '0', 'C'],
];

function handleKey(key: string) {
    if (key === 'C') {
        emit('clear');
    } else {
        emit('press', key);
    }
}
</script>

<template>
    <div class="grid grid-cols-3 gap-3">
        <template v-for="row in keys" :key="row.join('')">
            <button
                v-for="key in row"
                :key="key"
                type="button"
                class="group flex h-14 items-center justify-center rounded-2xl text-xl font-semibold transition-all duration-150 ease-[cubic-bezier(0.25,1,0.5,1)] select-none sm:h-16"
                :class="[
                    key === 'C'
                        ? 'bg-red-50 text-red-500 hover:bg-red-100 active:bg-red-200 active:scale-95'
                        : 'bg-gray-100 text-[#1C1C1E] hover:bg-gray-200 active:bg-gray-300 active:scale-95',
                ]"
                @click="handleKey(key)"
            >
                <span
                    v-if="key === 'C'"
                    class="text-sm font-semibold"
                >
                    Clear
                </span>
                <span v-else>{{ key }}</span>
            </button>
        </template>
    </div>
</template>
