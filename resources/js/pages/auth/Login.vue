<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Phone, Loader2, ArrowLeft, UserCheck, UserX } from '@lucide/vue';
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
const checkingMobile = ref(false);
const loginError = ref<string | null>(null);

const step = ref<'mobile' | 'pin'>('mobile');
const mobileNotFound = ref(false);

const errors = computed(() => page.props.errors as Record<string, string>);

async function checkMobile() {
    if (!mobileNumber.value.trim() || checkingMobile.value) return;
    checkingMobile.value = true;
    loginError.value = null;
    mobileNotFound.value = false;

    try {
        const res = await fetch('/tatap/check-mobile', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '' },
            body: JSON.stringify({ mobile_number: mobileNumber.value }),
        });
        const data = await res.json();
        if (data.exists) {
            step.value = 'pin';
        } else {
            mobileNotFound.value = true;
        }
    } catch {
        loginError.value = 'Network error. Please try again.';
    }
    checkingMobile.value = false;
}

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

function goBackToMobile() {
    step.value = 'mobile';
    pin.value = '';
    loginError.value = null;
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
        <!-- Step 1: Mobile Number -->
        <template v-if="step === 'mobile'">
            <div class="tatap-brand">
                <p class="tatap-wordmark">tatap</p>
                <p class="tatap-tagline">Cashless micro-payments</p>
            </div>
            <div class="text-center">
                <h2 class="text-lg font-bold text-[#1C1C1E]">Welcome back</h2>
                <p class="mt-1 text-sm text-gray-400">Enter your mobile number to continue</p>
            </div>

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
                        @keyup.enter="checkMobile"
                    />
                </div>
                <p
                    v-if="errors.mobile_number"
                    class="mt-1 text-xs text-red-500"
                >{{ errors.mobile_number }}</p>
            </div>

            <div
                v-if="mobileNotFound"
                class="flex items-center gap-2 rounded-xl bg-red-50 p-3 text-sm text-red-600"
            >
                <UserX class="h-4 w-4 shrink-0" />
                <span>No account found with this number.</span>
            </div>

            <button
                type="button"
                class="tatap-button !mt-2"
                :disabled="!mobileNumber.trim() || checkingMobile"
                @click="checkMobile"
            >
                <span v-if="checkingMobile" class="inline-flex items-center gap-2">
                    <Loader2 class="h-4 w-4 animate-spin" />
                    Checking...
                </span>
                <span v-else class="inline-flex items-center gap-2">
                    Next <UserCheck class="h-4 w-4" />
                </span>
            </button>
        </template>

        <!-- Step 2: PIN -->
        <template v-else-if="step === 'pin'">
            <button
                type="button"
                class="mb-2 flex items-center gap-1 text-xs text-gray-400 transition-colors hover:text-[#1C1C1E]"
                @click="goBackToMobile"
            >
                <ArrowLeft class="h-3.5 w-3.5" /> Change number
            </button>

            <div class="text-center">
                <p class="text-sm text-gray-400">Enter PIN for</p>
                <p class="text-lg font-bold text-[#1C1C1E]">{{ mobileNumber }}</p>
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
        </template>

        <p class="tatap-auth-footer">
            Don't have an account?
            <TextLink href="/register">Sign up</TextLink>
        </p>
    </div>
</template>