<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { Component } from 'vue';

defineProps<{
    label: string;
    value: number | string;
    icon: Component;
    tone?: 'default' | 'danger' | 'warning';
    href?: NonNullable<InertiaLinkProps['href']>;
}>();
</script>

<template>
    <component
        :is="href ? Link : 'div'"
        :href="href"
        class="flex items-center gap-4 rounded-xl border bg-card p-4 transition-colors"
        :class="href ? 'hover:bg-accent/50' : ''"
    >
        <span
            class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg"
            :class="{
                'bg-primary/10 text-primary': !tone || tone === 'default',
                'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300':
                    tone === 'danger',
                'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300':
                    tone === 'warning',
            }"
        >
            <component :is="icon" class="size-5" aria-hidden="true" />
        </span>
        <div class="min-w-0">
            <p class="text-2xl leading-none font-semibold tabular-nums">
                {{ value }}
            </p>
            <p class="mt-1 truncate text-sm text-muted-foreground">
                {{ label }}
            </p>
        </div>
    </component>
</template>
