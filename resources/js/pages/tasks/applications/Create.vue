<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import TaskApplicationController from '@/actions/App/Http/Controllers/TaskApplicationController';
import TaskFields from '@/components/forms/TaskFields.vue';
import PageLayout from '@/components/layout/PageLayout.vue';
import { pagePanelClass } from '@/lib/layout';
import { Button } from '@/components/ui/button';
import { index as applicationsIndex } from '@/routes/task-applications';
</script>

<template>
    <Head title="Заявка на тренажёр" />

    <PageLayout
        narrow
        title="Заявка на тренажёр"
        description="Опишите задачу — модератор проверит заявку и решит, публиковать ли тренажёр на арене."
    >
        <div :class="pagePanelClass">
            <Form
                v-bind="TaskApplicationController.store.form()"
                class="flex flex-col gap-4"
                v-slot="{ errors, processing }"
            >
                <TaskFields :errors="errors" require-reference>
                    <template #reference-hint>
                        Рабочее решение. Видно только модератору до публикации.
                    </template>
                    <template #answer-hint>
                        Ожидаемый вывод или результат проверки (текст).
                    </template>
                </TaskFields>

                <div class="flex flex-wrap gap-3">
                    <Button type="submit" :disabled="processing">
                        Отправить заявку
                    </Button>
                    <Button as-child variant="outline">
                        <Link :href="applicationsIndex()">Отмена</Link>
                    </Button>
                </div>
            </Form>
        </div>
    </PageLayout>
</template>