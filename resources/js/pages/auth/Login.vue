<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Eye, EyeOff, Lock, Mail } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Welcome back',
        description: 'Enter your credentials to access your Tatap wallet',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const showPassword = ref(false);

const togglePassword = (): void => {
    showPassword.value = !showPassword.value;
};
</script>

<template>
    <Head title="Log in" />

    <div
        v-if="status"
        class="mb-4 rounded-xl bg-emerald-50 p-3 text-center text-sm font-medium text-emerald-600"
    >
        {{ status }}
    </div>

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="relative z-10"
    >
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
                    autofocus
                    :tabindex="1"
                    autocomplete="email"
                    placeholder="you@example.com"
                />
            </div>
            <InputError :message="errors.email" />
        </div>

        <div class="tatap-field">
            <div class="mb-1 flex items-center justify-between">
                <label for="password">Password</label>
                <TextLink
                    v-if="canResetPassword"
                    :href="request()"
                    class="!mb-0 !text-xs !font-semibold"
                    :tabindex="5"
                >
                    Forgot password?
                </TextLink>
            </div>
            <div class="tatap-input-wrap">
                <span class="tatap-leading">
                    <Lock :size="18" />
                </span>
                <input
                    id="password"
                    :type="showPassword ? 'text' : 'password'"
                    name="password"
                    required
                    :tabindex="2"
                    autocomplete="current-password"
                    placeholder="Enter your password"
                />
                <button
                    type="button"
                    class="tatap-toggle-eye"
                    :tabindex="3"
                    aria-label="Toggle password visibility"
                    @click="togglePassword"
                >
                    <EyeOff v-if="showPassword" :size="18" />
                    <Eye v-else :size="18" />
                </button>
            </div>
            <InputError :message="errors.password" />
        </div>

        <div class="flex items-center gap-3">
            <Checkbox id="remember" name="remember" :tabindex="4" />
            <label for="remember" class="text-sm text-[#6B6D82]">
                Remember me
            </label>
        </div>

        <button
            type="submit"
            class="tatap-button mt-5"
            :tabindex="5"
            :disabled="processing"
            data-test="login-button"
        >
            <Spinner v-if="processing" />
            Log in
        </button>
    </Form>

    <div class="tatap-divider">
        <span>or continue with</span>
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
        Don't have an account?
        <TextLink
            :href="register()"
            :tabindex="6"
        >
            Sign up
        </TextLink>
    </p>
</template>
