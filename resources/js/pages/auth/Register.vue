<script setup lang="ts">
import { Head, router, setLayoutProps } from '@inertiajs/vue3';
import { ArrowLeft, Mail, Phone, User } from '@lucide/vue';
import { computed, ref, watch, watchEffect } from 'vue';
import InputError from '@/components/InputError.vue';
import PinInput from '@/components/tatap/PinInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';



type Step = 'info' | 'create-pin' | 'confirm-pin';
const step = ref<Step>('info');

watchEffect(() => {
    setLayoutProps({
        title: 'Create your account',
        description: 'Join Tatap and start making cashless payments in seconds.',
    });
});

const name = ref('');
const email = ref('');
const mobileNumber = ref('');
const pin = ref('');
const pinConfirmation = ref('');
const pinMismatch = ref(false);
const submitting = ref(false);

const stepIndex = computed(() => {
    const steps: Step[] = ['info', 'create-pin', 'confirm-pin'];

    return steps.indexOf(step.value) + 1;
});

const canProceedFromInfo = computed(() => name.value && email.value && mobileNumber.value);

watch(pin, (val) => {
    if (val.length === 4 && step.value === 'create-pin') {
        setTimeout(() => {
            step.value = 'confirm-pin';
        }, 300);
    }
});

watch(pinConfirmation, (val) => {
    if (val.length === 4 && step.value === 'confirm-pin' && !submitting.value) {
        pinMismatch.value = val !== pin.value;

        if (val !== pin.value) {
            setTimeout(() => {
                pinConfirmation.value = '';
                pinMismatch.value = false;
            }, 800);
        } else {
            setTimeout(() => {
                submitRegistration();
            }, 400);
        }
    }
});

function handleInfoNext() {
    if (canProceedFromInfo.value) {
        step.value = 'create-pin';
    }
}

function handleCreatePinComplete(newPin: string) {
    pin.value = newPin;
    setTimeout(() => {
        step.value = 'confirm-pin';
    }, 200);
}

function submitRegistration() {
    submitting.value = true;
    router.post('/register', {
        name: name.value,
        email: email.value,
        mobile_number: mobileNumber.value,
        pin: pin.value,
        pin_confirmation: pinConfirmation.value,
    }, {
        onFinish: () => {
            submitting.value = false;
        },
    });
}

function goBack() {
    if (step.value === 'confirm-pin') {
        step.value = 'create-pin';
        pin.value = '';
        pinConfirmation.value = '';
        pinMismatch.value = false;
    } else if (step.value === 'create-pin') {
        step.value = 'info';
        pin.value = '';
    }
}
</script>

<template>
    <Head title="Register" />

    <!-- Step indicator -->
    <div class="mb-6 flex items-center justify-center gap-2">
        <div
            v-for="s in 3"
            :key="s"
            class="h-1.5 rounded-full transition-all duration-300"
            :class="s <= stepIndex ? 'w-8 bg-[#10B981]' : 'w-4 bg-gray-200'"
        />
    </div>

    <!-- Step 1: Name + Email + Mobile Number -->
    <template v-if="step === 'info'">
        <div class="relative z-10 space-y-4">
            <div class="tatap-field">
                <label for="reg-name">Full name</label>
                <div class="tatap-input-wrap">
                    <span class="tatap-leading">
                        <User :size="18" />
                    </span>
                    <input
                        id="reg-name"
                        v-model="name"
                        type="text"
                        required
                        autofocus
                        :tabindex="1"
                        autocomplete="name"
                        placeholder="Juan Dela Cruz"
                    />
                </div>
            </div>

            <div class="tatap-field">
                <label for="reg-email">Email address</label>
                <div class="tatap-input-wrap">
                    <span class="tatap-leading">
                        <Mail :size="18" />
                    </span>
                    <input
                        id="reg-email"
                        v-model="email"
                        type="email"
                        required
                        :tabindex="2"
                        autocomplete="email"
                        placeholder="you@example.com"
                    />
                </div>
            </div>

            <div class="tatap-field">
                <label for="reg-mobile">Mobile number</label>
                <div class="tatap-input-wrap">
                    <span class="tatap-leading">
                        <Phone :size="18" />
                    </span>
                    <input
                        id="reg-mobile"
                        v-model="mobileNumber"
                        type="tel"
                        required
                        :tabindex="3"
                        autocomplete="tel"
                        placeholder="+63 9XX XXX XXXX"
                    />
                </div>
            </div>

            <button
                type="button"
                class="tatap-button"
                :disabled="!canProceedFromInfo"
                @click="handleInfoNext"
            >
                Next
            </button>
        </div>
    </template>

    <!-- Step 2: Create PIN -->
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
                <h2 class="text-lg font-bold text-[#1C1C1E]">Create your PIN</h2>
                <p class="mt-1 text-sm text-gray-400">This 4-digit PIN will be used to log in and authorize payments</p>
            </div>

            <PinInput
                v-model="pin"
                :length="4"
                @complete="handleCreatePinComplete"
            />
        </div>
    </template>

    <!-- Step 3: Confirm PIN -->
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
                <h2 class="text-lg font-bold text-[#1C1C1E]">Confirm your PIN</h2>
                <p class="mt-1 text-sm text-gray-400">Re-enter your 4-digit PIN to confirm</p>
            </div>

            <PinInput
                ref="confirmPinRef"
                v-model="pinConfirmation"
                :length="4"
                :disabled="pinMismatch || submitting"
            />

            <p
                v-if="pinMismatch"
                class="mt-4 rounded-xl bg-red-50 p-3 text-center text-sm text-red-500 animate-pulse"
            >
                PINs don't match. Please try again.
            </p>

            <!-- Auto-submit loading / errors -->
            <div v-if="submitting" class="mt-6 flex items-center justify-center gap-2 py-3">
                <Spinner />
                <span class="text-sm font-medium text-gray-400">Creating your account...</span>
            </div>
        </div>
    </template>

    <p class="tatap-auth-footer">
        Already have an account?
        <TextLink :href="login()">Log in</TextLink>
    </p>
</template>
