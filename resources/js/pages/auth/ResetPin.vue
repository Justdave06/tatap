<script setup lang="ts">
import { Form, Head, setLayoutProps } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { ref, computed, watchEffect } from 'vue';
import InputError from '@/components/InputError.vue';
import PinInput from '@/components/tatap/PinInput.vue';
import TextLink from '@/components/TextLink.vue';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';


const props = defineProps<{
    email: string;
    token: string;
    contactInfo: string;
}>();

watchEffect(() => {
    setLayoutProps({
        title: 'Reset your PIN',
        description: 'Enter the code sent to your email and create a new PIN.',
    });
});

type Step = 'otp' | 'create-pin' | 'confirm-pin';
const step = ref<Step>('otp');
const otpCode = ref('');
const newPin = ref('');
const confirmPin = ref('');
const pinMismatch = ref(false);

const stepIndex = computed(() => {
    const steps: Step[] = ['otp', 'create-pin', 'confirm-pin'];

    return steps.indexOf(step.value) + 1;
});

function handleOtpComplete(code: string) {
    otpCode.value = code;
}

function handleCreatePinComplete(pin: string) {
    newPin.value = pin;
    setTimeout(() => {
        step.value = 'confirm-pin';
    }, 200);
}

function handleConfirmPinComplete(pin: string) {
    confirmPin.value = pin;
    pinMismatch.value = pin !== newPin.value;

    if (pin !== newPin.value) {
        setTimeout(() => {
            confirmPin.value = '';
            pinMismatch.value = false;
        }, 800);
    }
}

function goBack() {
    if (step.value === 'confirm-pin') {
        step.value = 'create-pin';
        confirmPin.value = '';
        pinMismatch.value = false;
    } else if (step.value === 'create-pin') {
        step.value = 'otp';
        newPin.value = '';
    }
}
</script>

<template>
    <Head title="Reset PIN" />

    <!-- Step indicator -->
    <div class="mb-6 flex items-center justify-center gap-2">
        <div
            v-for="s in 3"
            :key="s"
            class="h-1.5 rounded-full transition-all duration-300"
            :class="s <= stepIndex ? 'w-8 bg-[#10B981]' : 'w-4 bg-gray-200'"
        />
    </div>

    <!-- Step 1: Enter OTP -->
    <template v-if="step === 'otp'">
        <div class="relative z-10">
            <p class="mb-4 text-center text-sm text-gray-400">
                We sent a 6-digit code to<br>
                <span class="font-semibold text-[#1C1C1E]">{{ contactInfo }}</span>
            </p>

            <Form
                action="/reset-pin"
                method="post"
                v-slot="{ errors, processing }"
            >
                <input type="hidden" name="email" :value="email" />
                <input type="hidden" name="token" :value="token" />
                <input type="hidden" name="otp" :value="otpCode" />

                <div class="flex justify-center">
                    <InputOTP
                        v-model="otpCode"
                        :maxlength="6"
                        :disabled="processing"
                        autofocus
                    >
                        <InputOTPGroup>
                            <InputOTPSlot
                                v-for="index in 6"
                                :key="index"
                                :index="index - 1"
                            />
                        </InputOTPGroup>
                    </InputOTP>
                </div>

                <InputError :message="errors.otp" class="mt-2 text-center" />

                <button
                    type="submit"
                    class="tatap-button mt-6"
                    :disabled="processing || otpCode.length !== 6"
                    data-test="verify-otp-button"
                >
                    <Spinner v-if="processing" />
                    Verify code
                </button>
            </Form>
        </div>
    </template>

    <!-- Step 2: Create new PIN -->
    <template v-else-if="step === 'create-pin'">
        <div class="relative z-10">
            <button
                type="button"
                class="mb-4 flex items-center gap-2 text-sm font-medium text-gray-400 transition-colors hover:text-[#1C1C1E]"
                @click="goBack"
            >
                <ArrowLeft class="h-4 w-4" />
                Back
            </button>

            <div class="mb-6 text-center">
                <h2 class="text-lg font-bold text-[#1C1C1E]">Create new PIN</h2>
                <p class="mt-1 text-sm text-gray-400">Choose a new 4-digit PIN for your account</p>
            </div>

            <PinInput
                v-model="newPin"
                :length="4"
                @complete="handleCreatePinComplete"
            />
        </div>
    </template>

    <!-- Step 3: Confirm new PIN -->
    <template v-else-if="step === 'confirm-pin'">
        <div class="relative z-10">
            <button
                type="button"
                class="mb-4 flex items-center gap-2 text-sm font-medium text-gray-400 transition-colors hover:text-[#1C1C1E]"
                @click="goBack"
            >
                <ArrowLeft class="h-4 w-4" />
                Back
            </button>

            <div class="mb-6 text-center">
                <h2 class="text-lg font-bold text-[#1C1C1E]">Confirm new PIN</h2>
                <p class="mt-1 text-sm text-gray-400">Re-enter your new PIN to confirm</p>
            </div>

            <PinInput
                v-model="confirmPin"
                :length="4"
                :disabled="pinMismatch"
                @complete="handleConfirmPinComplete"
            />

            <p
                v-if="pinMismatch"
                class="mt-4 rounded-xl bg-red-50 p-3 text-center text-sm text-red-500 animate-pulse"
            >
                PINs don't match. Please try again.
            </p>

            <Form
                v-if="confirmPin.length === 4 && !pinMismatch"
                action="/reset-pin"
                method="post"
                v-slot="{ errors, processing }"
                class="mt-6"
            >
                <input type="hidden" name="email" :value="email" />
                <input type="hidden" name="token" :value="token" />
                <input type="hidden" name="otp" :value="otpCode" />
                <input type="hidden" name="pin" :value="newPin" />
                <input type="hidden" name="pin_confirmation" :value="confirmPin" />

                <p v-if="errors.pin" class="mb-3 rounded-xl bg-red-50 p-3 text-center text-sm text-red-500">
                    {{ errors.pin }}
                </p>

                <button
                    type="submit"
                    class="tatap-button"
                    :disabled="processing"
                    data-test="reset-pin-button"
                >
                    <Spinner v-if="processing" />
                    Reset PIN
                </button>
            </Form>
        </div>
    </template>

    <p class="tatap-auth-footer">
        Remember your PIN?
        <TextLink :href="login()">Back to log in</TextLink>
    </p>
</template>
