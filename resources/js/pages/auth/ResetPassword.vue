<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Lock } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Spinner } from '@/components/ui/spinner';
import { update } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Reset password',
        description: 'Enter your new password below',
    },
});

const props = defineProps<{
    token: string;
    email: string;
    passwordRules: string;
}>();

const inputEmail = ref(props.email);
</script>

<template>
    <Head title="Reset password" />

    <Form
        v-bind="update.form()"
        :transform="(data) => ({ ...data, token, email })"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="relative z-10"
    >
        <div class="tatap-field">
            <label for="email">Email</label>
            <div class="tatap-input-wrap">
                <span class="tatap-leading">
                    <Lock :size="18" />
                </span>
                <input
                    id="email"
                    type="email"
                    name="email"
                    autocomplete="email"
                    :value="inputEmail"
                    readonly
                />
            </div>
            <InputError :message="errors.email" />
        </div>

        <div class="tatap-field">
            <label for="password">New password</label>
            <div class="tatap-input-wrap">
                <span class="tatap-leading">
                    <Lock :size="18" />
                </span>
                <input
                    id="password"
                    type="password"
                    name="password"
                    autocomplete="new-password"
                    autofocus
                    placeholder="Enter new password"
                    :passwordrules="passwordRules"
                />
            </div>
            <InputError :message="errors.password" />
        </div>

        <div class="tatap-field">
            <label for="password_confirmation">Confirm new password</label>
            <div class="tatap-input-wrap">
                <span class="tatap-leading">
                    <Lock :size="18" />
                </span>
                <input
                    id="password_confirmation"
                    type="password"
                    name="password_confirmation"
                    autocomplete="new-password"
                    placeholder="Confirm new password"
                    :passwordrules="passwordRules"
                />
            </div>
            <InputError :message="errors.password_confirmation" />
        </div>

        <button
            type="submit"
            class="tatap-button"
            :disabled="processing"
            data-test="reset-password-button"
        >
            <Spinner v-if="processing" />
            Reset password
        </button>
    </Form>
</template>
