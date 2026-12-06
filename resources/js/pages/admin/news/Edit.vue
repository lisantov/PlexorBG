<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import NewsController from '@/actions/App/Http/Controllers/Admin/NewsController';
import NewsFields from '@/components/forms/NewsFields.vue';
import ConfirmDeleteDialog from '@/components/shared/ConfirmDeleteDialog.vue';
import PageLayout from '@/components/layout/PageLayout.vue';
import { pagePanelClass } from '@/lib/layout';
import { Button } from '@/components/ui/button';
import { index as adminNewsIndex } from '@/routes/admin/news';
import type { NewsAdminEdit } from '@/types/news';

const props = defineProps<{
    news: NewsAdminEdit;
}>();
</script>

<template>
    <Head title="Редактировать новость" />

    <PageLayout narrow title="Редактировать новость">
        <div :class="[pagePanelClass, 'flex flex-col gap-4']">
            <Form
                v-bind="NewsController.update.form(props.news.id)"
                class="flex flex-col gap-4"
                enctype="multipart/form-data"
                set-defaults-on-success
                v-slot="{ errors, processing }"
            >
                <NewsFields
                    :key="news.id"
                    :errors="errors"
                    :news="news"
                />

                <div class="flex flex-wrap gap-4">
                    <Button type="submit" :disabled="processing"
                        >Сохранить</Button
                    >
                    <Link
                        :href="adminNewsIndex()"
                        class="py-2 text-sm underline"
                    >
                        Отмена
                    </Link>
                </div>
            </Form>

            <ConfirmDeleteDialog
                :form="NewsController.destroy.form(props.news.id)"
                title="Архивировать новость?"
                :description="`«${news.title}» скроется с сайта и перейдёт в архив.`"
            />
        </div>
    </PageLayout>
</template>