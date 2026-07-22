<script setup lang="ts">
import { Form, Head, setLayoutProps } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';
import { watchEffect } from 'vue';


defineProps<{
    status?: string;
}>();

watchEffect(() => {
    setLayoutProps({
        title: 'Verify your email',
        description: "We've sent a verification link to your email. Please check your inbox.",
    });
});
</script>

<template>
    <Head title="Email verification" />

    <div
        v-if="status === 'verification-link-sent'"
        class="mb-4 rounded-xl bg-emerald-50 p-3 text-center text-sm font-medium text-emerald-600"
    >
        A new verification link has been sent to your email.
    </div>

    <Form
        v-bind="send.form()"
        class="relative z-10"
        v-slot="{ processing }"
    >
        <button
            type="submit"
            class="tatap-button"
            :disabled="processing"
        >
            <Spinner v-if="processing" />
            Resend verification email
        </button>
    </Form>

    <p class="tatap-auth-footer">
        <TextLink
            :href="logout()"
            as="button"
        >
            Log out
        </TextLink>
    </p>
</template>
