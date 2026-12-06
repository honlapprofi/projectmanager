<script setup lang="ts">
import type { HoneypotData } from '@/types';

/**
 * Robotcsapda: ember számára láthatatlan mező + aláírt időbélyeg.
 */
defineProps<{ honeypot?: HoneypotData }>();
</script>

<template>
    <template v-if="honeypot?.enabled">
        <div
            aria-hidden="true"
            class="pointer-events-none absolute -left-[9999px] h-0 w-0 overflow-hidden opacity-0"
        >
            <label :for="`hp-${honeypot.field}`">Weboldal</label>
            <input
                :id="`hp-${honeypot.field}`"
                type="text"
                :name="honeypot.field"
                tabindex="-1"
                autocomplete="off"
                value=""
            />
        </div>
        <input
            type="hidden"
            :name="honeypot.timeField"
            :value="honeypot.token"
        />
    </template>
</template>
