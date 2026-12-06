<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import TaskController from '@/actions/App/Http/Controllers/Admin/TaskController';
import TaskFields from '@/components/forms/TaskFields.vue';
import ConfirmDeleteDialog from '@/components/shared/ConfirmDeleteDialog.vue';
import PageLayout from '@/components/layout/PageLayout.vue';
import { pagePanelClass } from '@/lib/layout';
import { Button } from '@/components/ui/button';
import { index as adminTasksIndex } from '@/routes/admin/tasks';
import type { TaskAdminFields } from '@/types/task-catalog';

const props = defineProps<{
    task: TaskAdminFields;
}>();
</script>

<template>
    <Head title="Редактировать тренажёр" />

    <PageLayout
        narrow
        title="Редактировать тренажёр"
        description="Содержимое и статус тренажёра."
    >
        <div :class="[pagePanelClass, 'flex flex-col gap-4']">
            <Form
                v-bind="TaskController.update.form(props.task.id)"
                class="flex flex-col gap-4"
                v-slot="{ errors, processing }"
            >
                <TaskFields :errors="errors" :values="task" show-status />

                <div class="flex flex-wrap gap-4">
                    <Button type="submit" :disabled="processing"
                        >Сохранить</Button
                    >
                    <Link
                        :href="adminTasksIndex()"
                        class="py-2 text-sm underline"
                    >
                        Отмена
                    </Link>
                </div>
            </Form>

            <ConfirmDeleteDialog
                :form="TaskController.destroy.form(props.task.id)"
                title="Архивировать тренажёр?"
                :description="`«${task.title}» исчезнет из каталога и перейдёт в архив.`"
            />
        </div>
    </PageLayout>
</template>