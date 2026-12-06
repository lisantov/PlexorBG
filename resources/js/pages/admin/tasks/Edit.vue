<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import TaskController from '@/actions/App/Http/Controllers/Admin/TaskController';
import TaskFields from '@/components/forms/TaskFields.vue';
import ConfirmDeleteDialog from '@/components/shared/ConfirmDeleteDialog.vue';
import PageLayout from '@/components/layout/PageLayout.vue';
import { pagePanelClass } from '@/lib/layout';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/format';
import { index as adminTasksIndex } from '@/routes/admin/tasks';
import type { TaskAdminFields } from '@/types/task-catalog';

const props = defineProps<{
    task: TaskAdminFields;
}>();

const testStatusLabel: Record<TaskAdminFields['test_generation_status'], string> = {
    none: 'Не генерировались',
    pending: 'Генерация…',
    succeeded: 'Успешно',
    failed: 'Ошибка',
};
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

            <section :class="[pagePanelClass, 'space-y-3']">
                <h2 class="text-lg font-semibold">Автотесты (Vitest)</h2>
                <p class="text-muted-foreground text-sm">
                    Статус:
                    <span class="text-foreground font-medium">{{
                        testStatusLabel[task.test_generation_status]
                    }}</span>
                    <span v-if="task.tests_generated_at" class="ml-2">
                        · обновлено
                        {{ formatDateTime(task.tests_generated_at) }}
                    </span>
                </p>
                <p
                    v-if="task.test_generation_error"
                    class="text-destructive text-sm whitespace-pre-wrap"
                >
                    {{ task.test_generation_error }}
                </p>
                <textarea
                    :value="task.automated_test_code ?? ''"
                    readonly
                    rows="14"
                    class="border-input bg-muted/30 w-full rounded-md border px-3 py-2 font-mono text-xs"
                    placeholder="Автотесты появятся после успешной генерации."
                />
            </section>

            <ConfirmDeleteDialog
                :form="TaskController.destroy.form(props.task.id)"
                title="Архивировать тренажёр?"
                :description="`«${task.title}» исчезнет из каталога и перейдёт в архив.`"
            />
        </div>
    </PageLayout>
</template>