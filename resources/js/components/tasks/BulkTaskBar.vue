<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ChevronUp, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { t } from '@/composables/useI18n';
import { bulk as bulkUpdate } from '@/routes/projects/tasks';
import type { TaskStatus, UserSummary } from '@/types';

/**
 * A kijelolt feladatok egyszerre modositasa. Addig semmi nem tortenik, amig a
 * Modositas gombot meg nem nyomjak, igy egy felrekattintas nem okoz bajt.
 */
const props = defineProps<{
    projectId: number;
    statuses: TaskStatus[];
    members: UserSummary[];
}>();
const selected = defineModel<number[]>('selected', { required: true });

const form = useForm({
    status_id: null as number | null,
    // null: nem valtozik, 0: nincs felelos, kulonben a tag azonositoja
    assignee: null as number | null,
    assignee_mode: 'replace' as 'replace' | 'add',
    due_mode: null as 'set' | 'clear' | null,
    due_date: '',
});

// Telefonon a mezok csak kerre nyilnak ki, hogy a lista latszodjon alattuk.
const expanded = ref(false);

const hasChange = computed(
    () =>
        form.status_id !== null ||
        form.assignee !== null ||
        form.due_mode === 'clear' ||
        (form.due_mode === 'set' && form.due_date !== ''),
);

/** A szerver a valaszokat a sajat mezoneveivel kuldi, ezert egyben mutatjuk. */
const error = computed(() => Object.values(form.errors)[0]);

function submit(): void {
    form.transform((data) => ({
        task_ids: selected.value,
        status_id: data.status_id,
        assignee_mode:
            data.assignee === null
                ? null
                : data.assignee === 0
                  ? 'clear'
                  : data.assignee_mode,
        assignee_id: data.assignee || null,
        due_mode: data.due_mode,
        due_date: data.due_mode === 'set' ? data.due_date : null,
    })).submit(bulkUpdate(props.projectId), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            expanded.value = false;
            selected.value = [];
        },
    });
}
</script>

<template>
    <form
        class="sticky bottom-3 z-20 flex flex-col gap-2 rounded-xl border bg-popover p-3 shadow-lg"
        :aria-label="t('tasks.bulk.toolbar')"
        @submit.prevent="submit"
    >
        <div class="grid grid-cols-2 items-center gap-2 lg:flex lg:flex-wrap">
            <div class="col-span-2 flex items-center gap-1">
                <span
                    class="text-sm font-medium tabular-nums"
                    aria-live="polite"
                    >{{
                        t('tasks.bulk.selected', { count: selected.length })
                    }}</span
                >
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    :aria-label="t('tasks.bulk.clear')"
                    :title="t('tasks.bulk.clear')"
                    @click="selected = []"
                    ><X
                /></Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    class="ml-auto lg:hidden"
                    :aria-expanded="expanded"
                    @click="expanded = !expanded"
                    >{{ t('tasks.bulk.toolbar') }}
                    <ChevronUp
                        class="transition-transform"
                        :class="expanded ? 'rotate-180' : ''"
                /></Button>
            </div>
            <div
                class="col-span-2 grid-cols-2 gap-2 lg:contents"
                :class="expanded ? 'grid' : 'hidden'"
            >
                <NativeSelect
                    v-model="form.status_id"
                    class="col-span-2 lg:w-52"
                    :aria-label="t('fields.status')"
                >
                    <option :value="null">{{ t('tasks.bulk.status') }}</option>
                    <option v-for="s in statuses" :key="s.id" :value="s.id">
                        {{ s.name }}
                    </option>
                </NativeSelect>
                <NativeSelect
                    v-model="form.assignee"
                    class="lg:w-52"
                    :class="form.assignee ? '' : 'col-span-2'"
                    :aria-label="t('fields.assignees')"
                >
                    <option :value="null">
                        {{ t('tasks.bulk.assignee') }}
                    </option>
                    <option :value="0">
                        {{ t('tasks.bulk.assignee_none') }}
                    </option>
                    <option v-for="m in members" :key="m.id" :value="m.id">
                        {{ m.name }}
                    </option>
                </NativeSelect>
                <NativeSelect
                    v-if="form.assignee"
                    v-model="form.assignee_mode"
                    class="lg:w-40"
                    :aria-label="t('tasks.bulk.assignee_mode')"
                >
                    <option value="replace">
                        {{ t('tasks.bulk.replace') }}
                    </option>
                    <option value="add">{{ t('tasks.bulk.add') }}</option>
                </NativeSelect>
                <NativeSelect
                    v-model="form.due_mode"
                    class="lg:w-52"
                    :class="form.due_mode === 'set' ? '' : 'col-span-2'"
                    :aria-label="t('fields.due_date')"
                >
                    <option :value="null">{{ t('tasks.bulk.due') }}</option>
                    <option value="set">{{ t('tasks.bulk.due_set') }}</option>
                    <option value="clear">
                        {{ t('tasks.bulk.due_clear') }}
                    </option>
                </NativeSelect>
                <Input
                    v-if="form.due_mode === 'set'"
                    v-model="form.due_date"
                    type="date"
                    required
                    class="lg:w-40"
                    :aria-label="t('tasks.bulk.due_set')"
                />
                <Button
                    type="submit"
                    class="col-span-2 lg:ml-auto"
                    :disabled="!hasChange || form.processing"
                >
                    <Spinner v-if="form.processing" />
                    {{ t('tasks.bulk.apply') }}
                </Button>
            </div>
        </div>
        <InputError :message="error" />
    </form>
</template>
