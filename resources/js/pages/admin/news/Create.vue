<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import NewsController from '@/actions/App/Http/Controllers/Admin/NewsController';
import NewsFields from '@/components/forms/NewsFields.vue';
import PageLayout from '@/components/layout/PageLayout.vue';
import { pagePanelClass } from '@/lib/layout';
import { Button } from '@/components/ui/button';
import { index as adminNewsIndex } from '@/routes/admin/news';
</script>

<template>
    <Head title="Добавить новость" />

    <PageLayout narrow title="Новая новость">
        <div :class="[pagePanelClass, 'flex flex-col gap-4']">
            <Form
                v-bind="NewsController.store.form()"
                class="flex flex-col gap-4"
                enctype="multipart/form-data"
                v-slot="{ errors, processing }"
            >
                <NewsFields :errors="errors" />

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
        </div>
    </PageLayout>
</template>