<script setup lang="ts">
import { Head, router, setLayoutProps, usePage } from '@inertiajs/vue3';
import { computed, ref, watch, watchEffect } from 'vue';
import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PinInput from '@/components/tatap/PinInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Spinner } from '@/components/ui/spinner';

defineProps<{
    status?: string;
    deviceUser?: {
        name: string;
        initial: string;
    } | null;
}>();

const page = usePage();
const pin = ref('');
const processing = ref(false);
const pinError = ref(false);
const loginError = ref<string | null>(null);

watchEffect(() => {
    setLayoutProps({
        title: 'Welcome back',
        description: 'Enter your 4-digit PIN to access your Tatap wallet',
    });
});

const errors = computed(() => page.props.errors as Record<string, string>);

watch(pin, (val) => {
    if (val.length === 4 && !processing.value) {
        submitPin(val);
    }
});

watch(() => errors.value.password, (val) => {
    if (val) {
        processing.value = false;
        pin.value = '';
        loginError.value = val;
        pinError.value = true;
        setTimeout(() => {
 pinError.value = false; 
}, 300);
    }
});

watch(() => errors.value, (val) => {
    const errorMessages = Object.values(val).filter(Boolean);

    if (errorMessages.length > 0) {
        loginError.value = errorMessages[0];
    }
}, { deep: true });

function submitPin(completedPin: string) {
    processing.value = true;
    loginError.value = null;

    router.post('/tatap/login', {
        password: completedPin,
    }, {
        preserveState: true,
        onFinish: () => {
            processing.value = false;
        },
    });
}
</script>

<template>
    <Head title="Log in" />

    <div
        v-if="status"
        class="mb-3 rounded-xl bg-emerald-50 p-3 text-center text-sm font-medium text-emerald-600"
    >
        {{ status }}
    </div>

    <div
        v-if="loginError && !status"
        class="mb-3 rounded-xl bg-red-50 p-3 text-center text-sm font-medium text-red-600"
    >
        {{ loginError }}
    </div>

    <div class="relative z-10">
        <!-- User avatar (if device cookie found) -->
        <div v-if="deviceUser" class="mb-6 flex items-center gap-3">
            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-[#10B981]/10 text-lg font-bold text-[#10B981]">
                {{ deviceUser.initial }}
            </div>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-[#1C1C1E]">{{ deviceUser.name }}</p>
            </div>
        </div>

        <div class="tatap-field">
            <label class="mb-1 block text-sm font-medium text-[#1C1C1E]">Enter your 4-digit PIN</label>
            <PinInput
                v-model="pin"
                :length="4"
                class="mt-2"
                :disabled="processing"
            />
            <InputError :message="errors.password" />
        </div>

        <Spinner v-if="processing" class="mt-4 mx-auto" />

        <!-- Forgot PIN -->
        <p class="mt-4 text-center text-sm">
            <TextLink href="/forgot-pin" class="!text-xs !font-semibold">
                Forgot PIN?
            </TextLink>
        </p>

        <!-- Face ID / Passkey -->
        <div class="mt-4">
            <PasskeyVerify
                label="Login with Face ID"
                loading-label="Authenticating..."
                separator="or"
            />
        </div>

        <p class="tatap-auth-footer">
            Don't have an account?
            <TextLink href="/register">Sign up</TextLink>
        </p>
    </div>
</template>
