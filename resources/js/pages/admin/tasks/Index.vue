<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AdminNav from '@/components/admin/AdminNav.vue';
import TaskController from '@/actions/App/Http/Controllers/Admin/TaskController';
import ConfirmDeleteDialog from '@/components/shared/ConfirmDeleteDialog.vue';
import PageLayout from '@/components/layout/PageLayout.vue';
import { formatDateTime } from '@/lib/format';
import { pagePanelClass } from '@/lib/layout';
import { Button } from '@/components/ui/button';
import {
    create as adminTaskCreate,
    edit as adminTaskEdit,
    index as adminTasksIndex,
} from '@/routes/admin/tasks';
import type {
    AdminTaskListItem,
    AdminTaskStatusFilter,
} from '@/types/admin';

const props = defineProps<{
    task_status: AdminTaskStatusFilter;
    tasks: AdminTaskListItem[];
}>();

const taskStatusOptions: {
    value: AdminTaskStatusFilter;
    label: string;
}[] = [
    { value: 'all', label: 'Все статусы' },
    { value: 'APPROVED', label: 'Опубликован' },
    { value: 'CREATED', label: 'На рассмотрении' },
    { value: 'REJECTED', label: 'Отклонён' },
    { value: 'ARCHIVED', label: 'В архиве' },
];

const taskStatusHref = (value: AdminTaskStatusFilter) =>
    adminTasksIndex({
        query: value === 'all' ? {} : { task_status: value },
    });

const taskStatusLabel = (status: AdminTaskListItem['status']) => {
    switch (status) {
        case 'APPROVED':
            return 'Опубликован';
        case 'CREATED':
            return 'На рассмотрении';
        case 'REJECTED':
            return 'Отклонён';
        case 'ARCHIVED':
            return 'В архиве';
        default:
            return status;
    }
};
</script>

<template>
    <Head title="Админ — тренажёры" />

    <PageLayout
        title="Админ-панель"
        description="Новости, тренажёры, заявки и пользователи."
    >
        <AdminNav active="tasks" />

        <div :class="[pagePanelClass, 'space-y-4']">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-muted-foreground">
                    Всего: {{ tasks.length }}
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    <div class="flex flex-wrap gap-1 text-sm">
                        <Link
                            v-for="option in taskStatusOptions"
                            :key="option.value"
                            :href="taskStatusHref(option.value)"
                            class="rounded-md border border-border px-3 py-1.5 transition-colors"
                            :class="
                                task_status === option.value
                                    ? 'bg-primary text-primary-foreground'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                        >
                            {{ option.label }}
                        </Link>
                    </div>
                    <Button as-child>
                        <Link :href="adminTaskCreate()">
                            Добавить тренажёр
                        </Link>
                    </Button>
                </div>
            </div>

            <p
                v-if="tasks.length === 0"
                class="border border-border px-4 py-8 text-center text-sm text-muted-foreground"
            >
                Тренажёров пока нет.
            </p>

            <ul
                v-else
                class="divide-y divide-border border border-border text-sm"
            >
                <li
                    v-for="item in tasks"
                    :key="item.id"
                    class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                >
                    <div class="min-w-0 space-y-1">
                        <p class="font-medium">{{ item.title }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ item.description }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            <span>{{ taskStatusLabel(item.status) }}</span>
                            <span class="ml-2">{{
                                formatDateTime(item.created_at)
                            }}</span>
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <Button as-child variant="outline" size="sm">
                            <Link :href="adminTaskEdit(item.id)">
                                Изменить
                            </Link>
                        </Button>
                        <ConfirmDeleteDialog
                            :form="TaskController.destroy.form(item.id)"
                            title="Архивировать тренажёр?"
                            :description="`«${item.title}» исчезнет из каталога.`"
                            size="sm"
                        />
                    </div>
                </li>
            </ul>
        </div>
    </PageLayout>
</template>