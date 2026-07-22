<script setup lang="ts">
import { Form, Head, setLayoutProps } from '@inertiajs/vue3';
import { Mail, Phone } from '@lucide/vue';
import { ref, watchEffect } from 'vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';


defineProps<{
    status?: string;
}>();

watchEffect(() => {
    setLayoutProps({
        title: 'Forgot PIN?',
        description: "Enter your email or mobile number and we'll send you a verification code.",
    });
});

type Method = 'email' | 'mobile';
const method = ref<Method>('email');
</script>

<template>
    <Head title="Forgot PIN" />

    <div
        v-if="status"
        class="mb-4 rounded-xl bg-emerald-50 p-3 text-center text-sm font-medium text-emerald-600"
    >
        {{ status }}
    </div>

    <!-- Method selector -->
    <div class="mb-5 flex gap-2">
        <button
            type="button"
            class="flex-1 rounded-xl border-2 px-3 py-2.5 text-sm font-medium transition-all"
            :class="method === 'email' ? 'border-[#10B981] bg-[#10B981]/5 text-[#10B981]' : 'border-gray-200 text-gray-400'"
            @click="method = 'email'"
        >
            <Mail class="mx-auto mb-1 h-4 w-4" />
            Email
        </button>
        <button
            type="button"
            class="flex-1 rounded-xl border-2 px-3 py-2.5 text-sm font-medium transition-all"
            :class="method === 'mobile' ? 'border-[#10B981] bg-[#10B981]/5 text-[#10B981]' : 'border-gray-200 text-gray-400'"
            @click="method = 'mobile'"
        >
            <Phone class="mx-auto mb-1 h-4 w-4" />
            Mobile
        </button>
    </div>

    <Form
        action="/forgot-pin"
        method="post"
        v-slot="{ errors, processing }"
        class="relative z-10"
    >
        <input type="hidden" name="method" :value="method" />

        <!-- Email field -->
        <div v-if="method === 'email'" class="tatap-field">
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
                    autocomplete="email"
                    placeholder="you@example.com"
                />
            </div>
            <InputError :message="errors.email" />
        </div>

        <!-- Mobile field -->
        <div v-else class="tatap-field">
            <label for="mobile">Mobile number</label>
            <div class="tatap-input-wrap">
                <span class="tatap-leading">
                    <Phone :size="18" />
                </span>
                <input
                    id="mobile"
                    type="tel"
                    name="mobile_number"
                    required
                    autofocus
                    autocomplete="tel"
                    placeholder="+63 9XX XXX XXXX"
                />
            </div>
            <InputError :message="errors.mobile_number" />
        </div>

        <button
            type="submit"
            class="tatap-button mt-5"
            :disabled="processing"
            data-test="send-otp-button"
        >
            <Spinner v-if="processing" />
            Send verification code
        </button>
    </Form>

    <p class="tatap-auth-footer">
        Remember your PIN?
        <TextLink :href="login()">Back to log in</TextLink>
    </p>
</template>
