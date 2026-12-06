<script setup lang="ts">
defineProps<{ name: string; color: string }>();
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full border px-2 py-0.5 text-xs font-medium whitespace-nowrap"
    >
        <span
            class="size-2 shrink-0 rounded-full"
            :style="{ backgroundColor: color }"
            aria-hidden="true"
        />
        {{ name }}
    </span>
</template>
