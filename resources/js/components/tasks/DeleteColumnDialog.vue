<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { t } from '@/composables/useI18n';
import { destroy as destroyColumn } from '@/routes/projects/columns';
import type { TaskStatus } from '@/types';

/**
 * Oszlop törlése egy projektből. A feladatai (ha vannak) a kiválasztott
 * oszlopba kerülnek; más projekteket nem érint.
 */
const props = defineProps<{
    projectId: number;
    status: TaskStatus | null;
    statuses: TaskStatus[];
}>();

const open = defineModel<boolean>('open', { required: true });

const targets = computed(() =>
    props.statuses.filter((s) => s.id !== props.status?.id),
);

const form = useForm<{ move_to_status_id: number | null }>({
    move_to_status_id: null,
});

watch(open, (isOpen) => {
    if (!isOpen) {
        return;
    }

    // Alapból a projekt alap oszlopa, ha nem épp azt töröljük, különben az első.
    form.clearErrors();
    form.move_to_status_id =
        targets.value.find((s) => s.is_default)?.id ??
        targets.value.find((s) => !s.is_completed)?.id ??
        targets.value[0]?.id ??
        null;
});

function submit(): void {
    if (!props.status) {
        return;
    }

    form.submit(destroyColumn([props.projectId, props.status.id]), {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    });
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>
                    {{
                        t('projects.columns.delete_title', {
                            name: status?.name ?? '',
                        })
                    }}
                </DialogTitle>
                <DialogDescription>
                    {{ t('projects.columns.delete_description') }}
                </DialogDescription>
            </DialogHeader>
            <form class="grid gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="column-move-to">{{
                        t('projects.columns.move_to')
                    }}</Label>
                    <NativeSelect
                        id="column-move-to"
                        v-model.number="form.move_to_status_id"
                    >
                        <option v-for="s in targets" :key="s.id" :value="s.id">
                            {{ s.name }}
                        </option>
                    </NativeSelect>
                    <InputError :message="form.errors.move_to_status_id" />
                    <InputError
                        :message="
                            (form.errors as Record<string, string>).status
                        "
                    />
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        @click="open = false"
                    >
                        {{ t('common.cancel') }}
                    </Button>
                    <Button
                        type="submit"
                        variant="destructive"
                        :disabled="form.processing || !targets.length"
                    >
                        {{ t('projects.columns.delete') }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
