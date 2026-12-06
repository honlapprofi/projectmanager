<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted } from 'vue';
import CommandPalette from '@/components/app/CommandPalette.vue';
import QuickTaskDialog from '@/components/app/QuickTaskDialog.vue';
import {
    isTypingTarget,
    paletteOpen,
    quickTaskOpen,
} from '@/composables/useQuickActions';

/**
 * Globális billentyűparancsok: N = új feladat, Ctrl+K / ⌘K = parancspaletta.
 */
const page = usePage();
const canCreate = computed(() => page.props.auth.user.role !== 'client');

function anyDialogOpen(): boolean {
    return (
        document.querySelector('[role="dialog"][data-state="open"]') !== null
    );
}

function onKeydown(event: KeyboardEvent): void {
    if (event.defaultPrevented || event.isComposing) {
        return;
    }

    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        paletteOpen.value = !paletteOpen.value;

        return;
    }

    if (
        event.key.toLowerCase() === 'n' &&
        !event.ctrlKey &&
        !event.metaKey &&
        !event.altKey &&
        canCreate.value &&
        !isTypingTarget(event.target) &&
        !anyDialogOpen()
    ) {
        event.preventDefault();
        quickTaskOpen.value = true;
    }
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <CommandPalette />
    <QuickTaskDialog v-if="canCreate" />
</template>
