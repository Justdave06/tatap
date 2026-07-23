<script setup lang="ts">
import { Head, router, usePage } from '@inertiajs/vue3';
import { Eye, EyeOff, Loader2 } from '@lucide/vue';
import { computed, ref } from 'vue';

const page = usePage();
const email = ref('');
const password = ref('');
const showPassword = ref(false);
const processing = ref(false);

const errors = computed(() => page.props.errors as Record<string, string>);

function submit() {
    processing.value = true;
    router.post('/06062001djc/ceo/admin/login', {
        email: email.value,
        password: password.value,
    }, {
        onFinish: () => {
 processing.value = false; 
},
    });
}
</script>

<template>
    <Head title="Admin Login" />

    <div class="flex min-h-screen items-center justify-center bg-gray-100 p-4">
        <div class="w-full max-w-sm rounded-2xl bg-white p-8 shadow-lg">
            <div class="mb-8 text-center">
                <h1 class="text-2xl font-bold text-gray-900">Admin Panel</h1>
                <p class="mt-1 text-sm text-gray-500">Sign in to manage the platform</p>
            </div>

            <form @submit.prevent="submit" class="space-y-5">
                <div>
                    <label for="email" class="mb-1.5 block text-sm font-medium text-gray-700">Email</label>
                    <input
                        id="email"
                        v-model="email"
                        type="email"
                        autocomplete="email"
                        required
                        class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm outline-none transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                        :class="{ 'border-red-400': errors.email }"
                        placeholder="admin@example.com"
                    />
                    <p v-if="errors.email" class="mt-1 text-xs text-red-500">{{ errors.email }}</p>
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium text-gray-700">Password</label>
                    <div class="relative">
                        <input
                            id="password"
                            v-model="password"
                            :type="showPassword ? 'text' : 'password'"
                            autocomplete="current-password"
                            required
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 pr-10 text-sm outline-none transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20"
                            :class="{ 'border-red-400': errors.email }"
                            placeholder="Enter your password"
                        />
                        <button
                            type="button"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                            @click="showPassword = !showPassword"
                        >
                            <Eye v-if="!showPassword" class="h-4 w-4" />
                            <EyeOff v-else class="h-4 w-4" />
                        </button>
                    </div>
                </div>

                <button
                    type="submit"
                    class="flex w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-blue-700 disabled:opacity-50"
                    :disabled="processing"
                >
                    <Loader2 v-if="processing" class="h-4 w-4 animate-spin" />
                    {{ processing ? 'Signing in...' : 'Sign in' }}
                </button>
            </form>
        </div>
    </div>
</template>
