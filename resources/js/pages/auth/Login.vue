<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Phone, Loader2 } from '@lucide/vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PinInput from '@/components/tatap/PinInput.vue';
import TextLink from '@/components/TextLink.vue';

defineProps<{
    status?: string;
}>();

const page = usePage();
const mobileNumber = ref('');
const pin = ref('');
const processing = ref(false);
const loginError = ref<string | null>(null);

const errors = computed(() => page.props.errors as Record<string, string>);

function handleSubmit() {
    if (processing.value) return;
    if (pin.value.length !== 4) return;

    processing.value = true;
    loginError.value = null;

    router.post('/tatap/login', {
        mobile_number: mobileNumber.value,
        password: pin.value,
    }, {
        onError: (errs) => {
            console.error('Login error:', errs);
            processing.value = false;
            pin.value = '';
        },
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
        v-if="loginError"
        class="mb-3 rounded-xl bg-red-50 p-3 text-center text-sm font-medium text-red-600"
    >
        {{ loginError }}
    </div>

    <div class="relative z-10 space-y-5">
        <div class="tatap-field">
            <label for="login-mobile">Mobile number</label>
            <div class="tatap-input-wrap">
                <span class="tatap-leading">
                    <Phone :size="18" />
                </span>
                <input
                    id="login-mobile"
                    v-model="mobileNumber"
                    type="tel"
                    required
                    autofocus
                    autocomplete="tel"
                    placeholder="+63 9XX XXX XXXX"
                />
            </div>
            <p
                v-if="errors.mobile_number"
                class="mt-1 text-xs text-red-500"
            >{{ errors.mobile_number }}</p>
        </div>

        <div class="tatap-field">
            <label class="mb-1 block text-center text-sm font-medium text-[#1C1C1E]">Enter your 4-digit PIN</label>
            <PinInput
                v-model="pin"
                :length="4"
                class="mt-2"
                :disabled="processing"
                @complete="handleSubmit"
            />
            <p
                v-if="errors.password"
                class="mt-1 text-center text-xs text-red-500"
            >{{ errors.password }}</p>
        </div>

        <button
            type="button"
            class="tatap-button !mt-6"
            :disabled="processing || pin.length !== 4"
            @click="handleSubmit"
        >
            <span v-if="processing" class="inline-flex items-center gap-2">
                <Loader2 class="h-4 w-4 animate-spin" />
                Logging in...
            </span>
            <span v-else>Log in</span>
        </button>

        <!-- Forgot PIN -->
        <p class="text-center text-sm">
            <TextLink href="/forgot-pin" class="!text-xs !font-semibold">
                Forgot PIN?
            </TextLink>
        </p>

        <!-- Face ID / Passkey -->
        <div class="mt-2">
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
