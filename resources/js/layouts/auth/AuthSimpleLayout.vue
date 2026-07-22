<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="tatap-auth-bg">
        <Head>
            <link
                rel="preconnect"
                href="https://fonts.googleapis.com"
            />
            <link
                rel="preconnect"
                href="https://fonts.gstatic.com"
                crossorigin="anonymous"
            />
            <link
                href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap"
                rel="stylesheet"
            />
        </Head>

        <div class="tatap-phone">
            <div class="tatap-screen">
                <div class="tatap-brand">
                    <p class="tatap-wordmark">tatap</p>
                    <p class="tatap-tagline">Cashless micro-payments</p>
                </div>

                <div>
                    <div
                        v-if="title || description"
                        class="tatap-heading-block text-center"
                    >
                        <h1>{{ title }}</h1>
                        <p v-if="description">{{ description }}</p>
                    </div>

                    <slot />
                </div>
            </div>
        </div>
    </div>
</template>
