<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';

const name = usePage().props.name;
</script>

<template>
    <!-- Összecsukott oldalsávban csak az ikon látszik. -->
    <span
        class="hidden size-8 shrink-0 items-center justify-center group-data-[collapsible=icon]:flex"
    >
        <img
            src="/images/logo/icon.svg"
            :alt="name"
            class="size-6 dark:hidden"
        />
        <img
            src="/images/logo/icon-white.svg"
            :alt="name"
            class="hidden size-6 dark:block"
        />
    </span>
    <span class="flex min-w-0 flex-col group-data-[collapsible=icon]:hidden">
        <img
            src="/images/logo/honlap-profi.svg"
            alt="honlap-profi"
            width="330"
            height="65"
            class="h-7 w-auto max-w-full self-start dark:hidden"
        />
        <img
            src="/images/logo/honlap-profi-white.webp"
            alt="honlap-profi"
            width="330"
            height="65"
            class="hidden h-7 w-auto max-w-full self-start dark:block"
        />
        <span class="truncate text-xs text-muted-foreground">{{ name }}</span>
    </span>
</template>
