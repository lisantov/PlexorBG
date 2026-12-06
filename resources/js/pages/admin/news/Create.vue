<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import NewsController from '@/actions/App/Http/Controllers/Admin/NewsController';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as adminIndex } from '@/routes/admin';
</script>

<template>
    <Head title="Добавить новость" />

    <div class="mx-auto max-w-lg px-4 py-10">
        <h1 class="mb-6 text-2xl font-semibold">Новая новость</h1>

        <Form
            v-bind="NewsController.store.form()"
            class="flex flex-col gap-4"
            enctype="multipart/form-data"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="title">Заголовок</Label>
                <Input id="title" name="title" required maxlength="255" />
                <InputError :message="errors.title" />
            </div>

            <div class="grid gap-2">
                <Label for="image">Изображение</Label>
                <Input
                    id="image"
                    name="image"
                    type="file"
                    accept="image/jpeg,image/png,image/webp,image/gif"
                />
                <p class="text-xs text-muted-foreground">
                    JPEG, PNG, WebP или GIF, до 5 МБ.
                </p>
                <InputError :message="errors.image" />
            </div>

            <div class="grid gap-2">
                <Label for="status">Статус</Label>
                <select
                    id="status"
                    name="status"
                    class="h-10 w-full border border-border bg-background px-3 text-sm"
                >
                    <option value="PUBLISHED" selected>Опубликовано</option>
                    <option value="DRAFT">Черновик</option>
                    <option value="HIDDEN">Скрыто</option>
                    <option value="ARCHIVED">В архиве</option>
                </select>
                <InputError :message="errors.status" />
            </div>

            <div class="grid gap-2">
                <Label for="content">Текст</Label>
                <textarea
                    id="content"
                    name="content"
                    required
                    rows="8"
                    class="w-full border border-border bg-background p-2 text-sm"
                />
                <InputError :message="errors.content" />
            </div>

            <div class="flex gap-4">
                <Button type="submit" :disabled="processing">Сохранить</Button>
                <Link
                    :href="adminIndex({ query: { tab: 'news' } })"
                    class="py-2 text-sm underline"
                >
                    Отмена
                </Link>
            </div>
        </Form>
    </div>
</template>
