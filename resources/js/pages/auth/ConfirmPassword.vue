<script setup lang="ts">
import { Form, Head, setLayoutProps } from '@inertiajs/vue3';
import { Lock } from '@lucide/vue';
import { watchEffect } from 'vue';
import {
    index as confirmOptions,
    store as confirmStore,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/password/confirm';

watchEffect(() => {
    setLayoutProps({
        title: 'Confirm your password',
        description: 'Please confirm your password to continue.',
    });
});
</script>

<template>
    <Head title="Confirm password" />

    <PasskeyVerify
        :routes="{
            options: confirmOptions(),
            submit: confirmStore(),
        }"
        label="Confirm with passkey"
        loading-label="Confirming..."
        separator="Or confirm with password"
    />

    <Form
        v-bind="store.form()"
        reset-on-success
        v-slot="{ errors, processing }"
        class="relative z-10"
    >
        <div class="tatap-field">
            <label for="password">Password</label>
            <div class="tatap-input-wrap">
                <span class="tatap-leading">
                    <Lock :size="18" />
                </span>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    autofocus
                    placeholder="Enter your password"
                />
            </div>
            <InputError :message="errors.password" />
        </div>

        <button
            type="submit"
            class="tatap-button"
            :disabled="processing"
            data-test="confirm-password-button"
        >
            <Spinner v-if="processing" />
            Confirm password
        </button>
    </Form>
</template>
