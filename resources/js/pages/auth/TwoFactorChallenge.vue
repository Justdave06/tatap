<script setup lang="ts">
import { Form, Head, setLayoutProps } from '@inertiajs/vue3';
import { computed, ref, watchEffect } from 'vue';
import InputError from '@/components/InputError.vue';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/two-factor/login';
import type { TwoFactorConfigContent } from '@/types';

const showRecoveryInput = ref<boolean>(false);
const code = ref<string>('');

const authConfigContent = computed<TwoFactorConfigContent>(() => {
    if (showRecoveryInput.value) {
        return {
            title: 'Recovery code',
            description:
                'Enter one of your emergency recovery codes to access your account.',
            buttonText: 'use an authentication code',
        };
    }

    return {
        title: 'Two-factor authentication',
        description:
            'Enter the 6-digit code from your authenticator app.',
        buttonText: 'use a recovery code',
    };
});

watchEffect(() => {
    setLayoutProps({
        title: authConfigContent.value.title,
        description: authConfigContent.value.description,
    });
});

const toggleRecoveryMode = (clearErrors: () => void): void => {
    showRecoveryInput.value = !showRecoveryInput.value;
    clearErrors();
    code.value = '';
};
</script>

<template>
    <Head title="Two-factor authentication" />

    <div class="space-y-6">
        <template v-if="!showRecoveryInput">
            <Form
                v-bind="store.form()"
                class="space-y-4"
                reset-on-error
                @error="code = ''"
                #default="{ errors, processing, clearErrors }"
            >
                <input type="hidden" name="code" :value="code" />
                <div
                    class="flex flex-col items-center justify-center space-y-4"
                >
                    <div class="flex w-full items-center justify-center">
                        <InputOTP
                            id="otp"
                            v-model="code"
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
                    <InputError :message="errors.code" />
                </div>
                <button
                    type="submit"
                    class="tatap-button"
                    :disabled="processing"
                >
                    <Spinner v-if="processing" />
                    Continue
                </button>
                <p class="tatap-auth-footer">
                    <span>or you can </span>
                    <button
                        type="button"
                        class="!p-0"
                        @click="() => toggleRecoveryMode(clearErrors)"
                    >
                        {{ authConfigContent.buttonText }}
                    </button>
                </p>
            </Form>
        </template>

        <template v-else>
            <Form
                v-bind="store.form()"
                class="space-y-4"
                reset-on-error
                #default="{ errors, processing, clearErrors }"
            >
                <div class="tatap-field">
                    <div class="tatap-input-wrap">
                        <input
                            name="recovery_code"
                            type="text"
                            placeholder="Enter recovery code"
                            :autofocus="showRecoveryInput"
                            class="!pl-4"
                            required
                        />
                    </div>
                    <InputError :message="errors.recovery_code" />
                </div>
                <button
                    type="submit"
                    class="tatap-button"
                    :disabled="processing"
                >
                    <Spinner v-if="processing" />
                    Continue
                </button>

                <p class="tatap-auth-footer">
                    <span>or you can </span>
                    <button
                        type="button"
                        class="!p-0"
                        @click="() => toggleRecoveryMode(clearErrors)"
                    >
                        {{ authConfigContent.buttonText }}
                    </button>
                </p>
            </Form>
        </template>
    </div>
</template>
