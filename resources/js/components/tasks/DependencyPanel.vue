<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { CircleCheck, Circle, Hourglass, Plus, X } from '@lucide/vue';
import { computed } from 'vue';
import DueDate from '@/components/app/DueDate.vue';
import NativeSelect from '@/components/app/NativeSelect.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { t } from '@/composables/useI18n';
import { show as showTask } from '@/routes/tasks';
import {
    destroy as destroyDependency,
    store as storeDependency,
} from '@/routes/tasks/dependencies';
import type { TaskDependencies } from '@/types';

/**
 * Mire var a feladat, es mi var ra.
 */
const props = defineProps<{
    taskId: number;
    completed: boolean;
    dependencies: TaskDependencies;
}>();

const form = useForm({ depends_on_id: null as number | null });
const open = computed(
    () => props.dependencies.predecessors.filter((d) => !d.is_completed).length,
);
const groups = computed(() =>
    [
        {
            key: 'waits_for',
            items: props.dependencies.predecessors,
            removable: props.dependencies.can_manage,
        },
        {
            key: 'blocks',
            items: props.dependencies.successors,
            removable: false,
        },
    ].filter((group) => group.items.length > 0),
);

function add(): void {
    form.submit(storeDependency(props.taskId), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
}

function remove(id: number): void {
    router.delete(
        destroyDependency({ task: props.taskId, predecessor: id }).url,
        { preserveScroll: true },
    );
}
</script>

<template>
    <section class="rounded-xl border bg-card">
        <header
            class="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-3"
        >
            <h2 class="inline-flex items-center gap-2 font-semibold">
                <Hourglass class="size-4" aria-hidden="true" />
                {{ t('dependencies.title') }}
            </h2>
            <p
                v-if="dependencies.predecessors.length && !completed"
                class="text-sm"
                :class="
                    open
                        ? 'text-amber-700 dark:text-amber-400'
                        : 'text-emerald-700 dark:text-emerald-400'
                "
            >
                {{
                    open
                        ? t('dependencies.waiting', { count: open })
                        : t('dependencies.ready')
                }}
            </p>
        </header>

        <div v-for="group in groups" :key="group.key" class="border-b">
            <h3 class="px-4 pt-3 text-xs font-medium text-muted-foreground">
                {{ t(`dependencies.${group.key}`) }}
            </h3>
            <ul class="pb-2">
                <li
                    v-for="item in group.items"
                    :key="item.id"
                    class="flex items-center gap-2 px-4 py-1.5 text-sm"
                >
                    <component
                        :is="item.is_completed ? CircleCheck : Circle"
                        class="size-4 shrink-0"
                        :class="
                            item.is_completed
                                ? 'text-emerald-600'
                                : 'text-muted-foreground'
                        "
                        aria-hidden="true"
                    />
                    <Link
                        :href="showTask(item.id)"
                        class="min-w-0 flex-1 truncate hover:underline"
                        :class="
                            item.is_completed
                                ? 'text-muted-foreground line-through'
                                : ''
                        "
                        >{{ item.title }}</Link
                    >
                    <DueDate
                        v-if="item.due_date"
                        :date="item.due_date"
                        :completed="item.is_completed"
                    />
                    <Button
                        v-if="group.removable"
                        variant="ghost"
                        size="icon-sm"
                        :aria-label="
                            t('dependencies.remove', { name: item.title })
                        "
                        @click="remove(item.id)"
                        ><X
                    /></Button>
                </li>
            </ul>
        </div>

        <p
            v-if="groups.length === 0"
            class="px-4 pt-4 text-sm text-muted-foreground"
            :class="dependencies.can_manage ? '' : 'pb-4'"
        >
            {{ t('dependencies.none') }}
        </p>

        <form
            v-if="dependencies.can_manage"
            class="grid gap-2 p-4"
            @submit.prevent="add"
        >
            <div class="flex gap-2">
                <NativeSelect
                    v-model="form.depends_on_id"
                    class="min-w-0 flex-1"
                    :aria-label="t('dependencies.choose')"
                >
                    <option :value="null">
                        {{ t('dependencies.choose') }}
                    </option>
                    <option
                        v-for="task in dependencies.candidates"
                        :key="task.id"
                        :value="task.id"
                    >
                        {{ task.title }}
                    </option>
                </NativeSelect>
                <Button
                    type="submit"
                    variant="outline"
                    :disabled="form.depends_on_id === null || form.processing"
                >
                    <Plus /> {{ t('dependencies.add') }}
                </Button>
            </div>
            <InputError :message="form.errors.depends_on_id" />
        </form>
    </section>
</template>
