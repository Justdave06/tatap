<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Eye, EyeOff, Lock, Mail, User } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineProps<{
    passwordRules: string;
}>();

defineOptions({
    layout: {
        title: 'Create your account',
        description: 'Join Tatap and start making cashless payments in seconds.',
    },
});

const showPassword = ref(false);
const showPasswordConfirm = ref(false);

const togglePassword = (): void => {
    showPassword.value = !showPassword.value;
};

const togglePasswordConfirm = (): void => {
    showPasswordConfirm.value = !showPasswordConfirm.value;
};
</script>

<template>
    <Head title="Register" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="relative z-10"
    >
        <div class="tatap-field">
            <label for="name">Full name</label>
            <div class="tatap-input-wrap">
                <span class="tatap-leading">
                    <User :size="18" />
                </span>
                <input
                    id="name"
                    type="text"
                    name="name"
                    required
                    autofocus
                    :tabindex="1"
                    autocomplete="name"
                    placeholder="Juan Dela Cruz"
                />
            </div>
            <InputError :message="errors.name" />
        </div>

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
                    required
                    :tabindex="2"
                    autocomplete="email"
                    placeholder="you@example.com"
                />
            </div>
            <InputError :message="errors.email" />
        </div>

        <div class="tatap-field">
            <label for="password">Password</label>
            <div class="tatap-input-wrap">
                <span class="tatap-leading">
                    <Lock :size="18" />
                </span>
                <input
                    id="password"
                    :type="showPassword ? 'text' : 'password'"
                    name="password"
                    required
                    :tabindex="3"
                    autocomplete="new-password"
                    placeholder="Create a password"
                    :passwordrules="passwordRules"
                />
                <button
                    type="button"
                    class="tatap-toggle-eye"
                    :tabindex="4"
                    aria-label="Toggle password visibility"
                    @click="togglePassword"
                >
                    <EyeOff v-if="showPassword" :size="18" />
                    <Eye v-else :size="18" />
                </button>
            </div>
            <InputError :message="errors.password" />
        </div>

        <div class="tatap-field">
            <label for="password_confirmation">Confirm password</label>
            <div class="tatap-input-wrap">
                <span class="tatap-leading">
                    <Lock :size="18" />
                </span>
                <input
                    id="password_confirmation"
                    :type="showPasswordConfirm ? 'text' : 'password'"
                    name="password_confirmation"
                    required
                    :tabindex="5"
                    autocomplete="new-password"
                    placeholder="Confirm your password"
                    :passwordrules="passwordRules"
                />
                <button
                    type="button"
                    class="tatap-toggle-eye"
                    :tabindex="6"
                    aria-label="Toggle password visibility"
                    @click="togglePasswordConfirm"
                >
                    <EyeOff v-if="showPasswordConfirm" :size="18" />
                    <Eye v-else :size="18" />
                </button>
            </div>
            <InputError :message="errors.password_confirmation" />
        </div>

        <button
            type="submit"
            class="tatap-button"
            :tabindex="7"
            :disabled="processing"
            data-test="register-user-button"
        >
            <Spinner v-if="processing" />
            Create account
        </button>
    </Form>

    <div class="tatap-divider">
        <span>or sign up with</span>
    </div>

    <div class="tatap-social-row">
        <button type="button" class="tatap-social-btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2c3 0 5.5 1.5 7 4l-3 3c-1-1.5-2.5-2-4-2s-3 .5-4 2l-3-3c1.5-2.5 4-4 7-4z"/><path d="M5 10l7 7 7-7"/></svg>
            Apple
        </button>
        <button type="button" class="tatap-social-btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
            Google
        </button>
    </div>

    <p class="tatap-auth-footer">
        Already have an account?
        <TextLink
            :href="login()"
            :tabindex="8"
        >
            Log in
        </TextLink>
    </p>
</template>
