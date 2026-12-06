<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import CatalogCard from '@/components/shared/CatalogCard.vue';
import ListFilters from '@/components/shared/ListFilters.vue';
import PageLayout from '@/components/layout/PageLayout.vue';
import { Button } from '@/components/ui/button';
import { create as adminTaskCreate } from '@/routes/admin/tasks';
import {
    create as taskApplicationCreate,
    index as taskApplicationsIndex,
} from '@/routes/task-applications';
import { index as tasksIndex } from '@/routes/tasks';
import type { TaskListItem, TaskSort } from '@/types/task-catalog';

type Props = {
    items: TaskListItem[];
    sort: TaskSort;
    search: string;
};

const props = defineProps<Props>();

const listQuery = (sort: TaskSort) => ({
    sort,
    ...(props.search !== '' ? { search: props.search } : {}),
});

const sortOptions = [
    { value: 'latest', label: 'Сначала новые' },
    { value: 'likes', label: 'По лайкам' },
] as const;

const page = usePage();
const isAdmin = computed(() => page.props.auth.isAdmin);
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head title="Тренажёры" />

    <PageLayout
        title="Тренажёры"
        description="Задачи на арене — решай, лайкай и обсуждай подходы."
    >
        <template #actions>
            <Button v-if="user && !isAdmin" as-child variant="outline">
                <Link :href="taskApplicationsIndex()">Мои заявки</Link>
            </Button>
            <Button v-if="user && !isAdmin" as-child>
                <Link :href="taskApplicationCreate()"
                    >Предложить тренажёр</Link
                >
            </Button>
            <Button v-if="isAdmin" as-child variant="secondary">
                <Link :href="adminTaskCreate()">Добавить</Link>
            </Button>
        </template>

        <ListFilters
            :form="tasksIndex.form()"
            :search="search"
            :sort="sort"
            :sort-options="[...sortOptions]"
            :sort-href="
                (value) =>
                    tasksIndex({ query: listQuery(value as TaskSort) })
            "
            :reset-href="tasksIndex({ query: { sort } })"
        />

        <p v-if="items.length === 0" class="text-base text-muted-foreground">
            <template v-if="search !== ''">
                Ничего не найдено по запросу «{{ search }}».
            </template>
            <template v-else>Пока нет опубликованных тренажёров.</template>
        </p>

        <div v-else class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            <CatalogCard
                v-for="item in items"
                :key="item.id"
                kind="task"
                :task="item"
                :can-like="!!user"
                :show-admin-link="isAdmin"
            />
        </div>
    </PageLayout>
</template>