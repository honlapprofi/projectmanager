<script setup lang="ts">
import { Search } from '@lucide/vue';
import { computed, ref } from 'vue';
import { t } from '@/composables/useI18n';

type PickableUser = { id: number; name: string; role?: string };

const props = defineProps<{
    users: PickableUser[];
    locked?: number[];
    name?: string;
}>();
const model = defineModel<number[]>({ required: true });

const query = ref('');
const filtered = computed(() => {
    const q = query.value.trim().toLocaleLowerCase('hu');

    return q === ''
        ? props.users
        : props.users.filter((u) => u.name.toLocaleLowerCase('hu').includes(q));
});

function toggle(id: number, checked: boolean): void {
    if (props.locked?.includes(id)) {
        return;
    }

    model.value = checked
        ? [...new Set([...model.value, id])]
        : model.value.filter((value) => value !== id);
}
</script>

<template>
    <div class="rounded-md border">
        <div v-if="users.length > 6" class="relative border-b">
            <Search
                class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                aria-hidden="true"
            />
            <input
                v-model="query"
                type="search"
                class="h-9 w-full bg-transparent pr-3 pl-8 text-sm outline-none"
                :placeholder="t('common.search_people')"
                :aria-label="t('common.search_people')"
            />
        </div>
        <ul class="max-h-56 overflow-y-auto p-1" role="list">
            <li v-for="user in filtered" :key="user.id">
                <label
                    class="flex cursor-pointer items-center gap-3 rounded-md px-2 py-1.5 text-sm hover:bg-accent"
                    :class="locked?.includes(user.id) ? 'opacity-70' : ''"
                >
                    <input
                        type="checkbox"
                        class="size-4 accent-primary"
                        :checked="model.includes(user.id)"
                        :disabled="locked?.includes(user.id)"
                        @change="
                            toggle(
                                user.id,
                                ($event.target as HTMLInputElement).checked,
                            )
                        "
                    />
                    <span class="min-w-0 flex-1 truncate">{{ user.name }}</span>
                    <span
                        v-if="user.role"
                        class="text-xs text-muted-foreground"
                        >{{ t(`roles.${user.role}`) }}</span
                    >
                </label>
            </li>
            <li
                v-if="filtered.length === 0"
                class="px-2 py-3 text-center text-sm text-muted-foreground"
            >
                {{ t('common.no_results') }}
            </li>
        </ul>
    </div>
</template>
