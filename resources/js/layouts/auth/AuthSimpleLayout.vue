<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { login } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();

const appName = import.meta.env.VITE_APP_NAME || 'Honlap-profi Projektkezelő';
</script>

<template>
    <div
        class="auth-theme dark flex min-h-svh flex-col items-center justify-center gap-6 p-4 sm:p-6 md:p-10"
    >
        <div class="w-full max-w-md">
            <div class="flex flex-col gap-6">
                <Link :href="login()" class="flex flex-col items-center gap-2">
                    <img
                        src="/images/logo/honlap-profi-white.webp"
                        alt="honlap-profi"
                        width="330"
                        height="65"
                        class="h-10 w-auto sm:h-12"
                    />
                    <span
                        class="text-sm font-medium tracking-wide text-muted-foreground"
                        >{{ appName }}</span
                    >
                </Link>

                <div class="auth-card rounded-2xl p-6 sm:p-8">
                    <div class="mb-6 space-y-2 text-center">
                        <h1
                            class="auth-gradient-text text-2xl font-semibold tracking-tight"
                        >
                            {{ title }}
                        </h1>
                        <p class="text-sm text-muted-foreground">
                            {{ description }}
                        </p>
                    </div>
                    <slot />
                </div>
            </div>
        </div>
    </div>
</template>
