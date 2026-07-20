<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';

defineProps<{
    title?: string;
    description?: string;
}>();

const logoReady = ref(false);
const formReady = ref(false);

onMounted(() => {
    requestAnimationFrame(() => {
        logoReady.value = true;
    });

    setTimeout(() => {
        formReady.value = true;
    }, 600);
});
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
                <div
                    v-if="logoReady"
                    class="tatap-brand"
                >
                    <p class="tatap-wordmark">tatap</p>
                    <p class="tatap-tagline">Cashless micro-payments</p>
                </div>

                <div
                    v-if="formReady"
                    class="animate-form-slide-up"
                >
                    <div
                        v-if="title || description"
                        class="tatap-heading-block"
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
