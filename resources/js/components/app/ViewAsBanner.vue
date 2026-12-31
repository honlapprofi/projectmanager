<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Eye, Undo2 } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { t } from '@/composables/useI18n';
import { stop } from '@/routes/view-as';

/**
 * Vegig lathato sav, amig a foadmin mas felhasznalo szemevel nezi a rendszert.
 */
const page = usePage();
const viewAs = computed(() => page.props.viewAs);
</script>

<template>
    <div
        v-if="viewAs"
        role="status"
        class="sticky top-0 z-30 flex flex-wrap items-center gap-x-3 gap-y-2 bg-amber-300 px-4 py-2 text-sm text-amber-950 md:rounded-t-xl"
    >
        <Eye class="size-4 shrink-0" aria-hidden="true" />
        <p class="min-w-0 flex-1 basis-48">
            <strong class="font-semibold">{{
                t('view_as.banner', {
                    name: viewAs.name,
                    role: viewAs.role_label,
                })
            }}</strong>
            {{ t('view_as.read_only') }}
        </p>
        <Button
            size="sm"
            class="shrink-0 bg-amber-950 text-amber-50 hover:bg-amber-900"
            @click="router.post(stop().url)"
        >
            <Undo2 /> {{ t('view_as.stop') }}
        </Button>
    </div>
</template>
