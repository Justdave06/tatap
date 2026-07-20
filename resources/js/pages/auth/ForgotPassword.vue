<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Mail } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Forgot password?',
        description: "No worries, we'll send you reset instructions.",
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head title="Forgot password" />

    <div
        v-if="status"
        class="mb-4 rounded-xl bg-emerald-50 p-3 text-center text-sm font-medium text-emerald-600"
    >
        {{ status }}
    </div>

    <Form v-bind="email.form()" v-slot="{ errors, processing }" class="relative z-10">
        <div class="tatap-field">
            <label for="email">Email address</label>
            <div class="tatap-input-wrap">
                <span class="tatap-leading">
                    <Mail :size="18" />
                </span>
                <input
                    id="email"
                    type="email"
                    name="email"
                    autocomplete="off"
                    autofocus
                    placeholder="you@example.com"
                />
            </div>
            <InputError :message="errors.email" />
        </div>

        <button
            type="submit"
            class="tatap-button"
            :disabled="processing"
            data-test="email-password-reset-link-button"
        >
            <Spinner v-if="processing" />
            Send reset link
        </button>
    </Form>

    <p class="tatap-auth-footer">
        Remember your password?
        <TextLink :href="login()">
            Back to log in
        </TextLink>
    </p>
</template>
