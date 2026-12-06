<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import TaskController from '@/actions/App/Http/Controllers/Admin/TaskController';
import TaskFields from '@/components/forms/TaskFields.vue';
import PageLayout from '@/components/layout/PageLayout.vue';
import { pagePanelClass } from '@/lib/layout';
import { Button } from '@/components/ui/button';
import { index as adminTasksIndex } from '@/routes/admin/tasks';
</script>

<template>
    <Head title="Новый тренажёр" />

    <PageLayout
        narrow
        title="Новый тренажёр"
        description="Публикация сразу в каталоге после сохранения."
    >
        <div :class="[pagePanelClass, 'flex flex-col gap-4']">
            <Form
                v-bind="TaskController.store.form()"
                class="flex flex-col gap-4"
                v-slot="{ errors, processing }"
            >
                <TaskFields :errors="errors">
                    <template #reference-hint>
                        Необязательно — можно добавить позже.
                    </template>
                </TaskFields>

                <div class="flex flex-wrap gap-4">
                    <Button type="submit" :disabled="processing">
                        Опубликовать
                    </Button>
                    <Link
                        :href="adminTasksIndex()"
                        class="py-2 text-sm underline"
                    >
                        Отмена
                    </Link>
                </div>
            </Form>
        </div>
    </PageLayout>
</template>