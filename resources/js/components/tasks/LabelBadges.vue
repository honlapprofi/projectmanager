<script setup lang="ts">
import type { TaskLabel } from '@/types';

/**
 * Cimkek egymas mellett. A szin csak a hatteret es a keretet adja, a szoveg a
 * tema szine marad, igy barmilyen valasztott szin mellett olvashato.
 */
defineProps<{ labels?: TaskLabel[] }>();
</script>

<template>
    <span
        v-for="label in labels ?? []"
        :key="label.id"
        class="inline-flex max-w-40 items-center rounded border px-1.5 py-0.5 text-xs font-medium"
        :style="{
            backgroundColor: `color-mix(in srgb, ${label.color} 18%, transparent)`,
            borderColor: `color-mix(in srgb, ${label.color} 55%, transparent)`,
        }"
        ><span class="truncate">{{ label.name }}</span></span
    >
</template>
