<script setup lang="ts">
import { computed } from 'vue';
import { formatDuration } from '@/composables/useDuration';
import { t } from '@/composables/useI18n';
import type { RetainerStatus } from '@/types';

/**
 * Egy karbantartasi keret havi allapota: felhasznalt es maradt ido.
 */
const props = defineProps<{ retainer: RetainerStatus; label?: string }>();

const total = computed(() => props.retainer.monthly_minutes * 60);
const left = computed(() => total.value - props.retainer.used_seconds);
const tone = computed(() => {
    if (props.retainer.percent >= 100) {
        return 'bg-red-600';
    }

    return props.retainer.percent >= props.retainer.warning_percent
        ? 'bg-amber-500'
        : 'bg-primary';
});
</script>

<template>
    <div class="grid gap-1.5 text-sm">
        <div class="flex flex-wrap items-baseline justify-between gap-x-4">
            <span v-if="label" class="font-medium">{{ label }}</span>
            <span class="text-muted-foreground tabular-nums">{{
                t('retainers.used', {
                    used: formatDuration(retainer.used_seconds),
                    total: formatDuration(total),
                })
            }}</span>
            <span class="font-medium tabular-nums">{{
                left >= 0
                    ? t('retainers.remaining', { time: formatDuration(left) })
                    : t('retainers.over', { time: formatDuration(-left) })
            }}</span>
        </div>
        <div
            class="h-2 overflow-hidden rounded-full bg-muted"
            role="meter"
            :aria-label="label ?? retainer.name"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-valuenow="Math.min(100, retainer.percent)"
            :aria-valuetext="`${retainer.percent}%`"
        >
            <div
                class="h-full rounded-full transition-[width]"
                :class="tone"
                :style="{ width: `${Math.min(100, retainer.percent)}%` }"
            />
        </div>
    </div>
</template>
