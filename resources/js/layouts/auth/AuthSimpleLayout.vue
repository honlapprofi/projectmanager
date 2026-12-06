<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { login } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();

const appName = import.meta.env.VITE_APP_NAME || 'Projektkezelő';
</script>

<template>
    <div
        class="auth-theme dark flex min-h-svh flex-col items-center justify-center gap-6 p-4 sm:p-6 md:p-10"
    >
        <div class="w-full max-w-md">
            <div class="flex flex-col gap-6">
                <Link
                    :href="login()"
                    class="flex items-center justify-center gap-3 font-semibold tracking-tight"
                >
                    <span
                        class="flex size-10 items-center justify-center rounded-xl bg-gradient-to-br from-violet-600 via-fuchsia-600 to-pink-600 shadow-lg shadow-fuchsia-900/40"
                    >
                        <AppLogoIcon class="size-6 text-white" />
                    </span>
                    <span class="text-lg text-white">{{ appName }}</span>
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
