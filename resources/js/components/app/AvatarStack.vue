<script setup lang="ts">
import { computed } from 'vue';
import type { UserSummary } from '@/types';

const props = withDefaults(
    defineProps<{ users: UserSummary[]; max?: number }>(),
    { max: 3 },
);

const visible = computed(() => props.users.slice(0, props.max));
const rest = computed(() => props.users.length - visible.value.length);
</script>

<template>
    <div class="flex -space-x-2" :title="users.map((u) => u.name).join(', ')">
        <span
            v-for="user in visible"
            :key="user.id"
            class="inline-flex size-7 items-center justify-center rounded-full border-2 border-background bg-primary/10 text-[11px] font-semibold text-primary"
        >
            {{ user.initials }}
        </span>
        <span
            v-if="rest > 0"
            class="inline-flex size-7 items-center justify-center rounded-full border-2 border-background bg-muted text-[11px] font-semibold text-muted-foreground"
        >
            +{{ rest }}
        </span>
    </div>
</template>
