<script setup lang="ts">
import InputError from '@/components/forms/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { NewsAdminEdit } from '@/types/news';

type Props = {
    errors: Partial<
        Record<'title' | 'image' | 'status' | 'content', string | undefined>
    >;
    news?: NewsAdminEdit;
};

defineProps<Props>();

const areaClass =
    'w-full rounded-md border border-border bg-background p-2 text-sm';

const statusValue = (news?: NewsAdminEdit) => news?.status ?? 'PUBLISHED';
</script>

<template>
    <div class="grid gap-2">
        <Label for="title">Заголовок</Label>
        <Input
            id="title"
            name="title"
            required
            maxlength="255"
            :default-value="news?.title ?? ''"
        />
        <InputError :message="errors.title" />
    </div>

    <div class="grid gap-2">
        <Label for="image">Изображение</Label>
        <img
            v-if="news?.image_url"
            :src="news.image_url"
            :alt="news.title"
            class="max-h-48 w-full rounded-md border border-border object-cover"
        />
        <Input
            id="image"
            name="image"
            type="file"
            accept="image/jpeg,image/png,image/webp,image/gif"
        />
        <p class="text-xs text-muted-foreground">
            <template v-if="news?.image_url">
                JPEG, PNG, WebP или GIF, до 5 МБ. Пустое поле — не менять.
            </template>
            <template v-else>
                JPEG, PNG, WebP или GIF, до 5 МБ.
            </template>
        </p>
        <label
            v-if="news?.image_url"
            class="flex items-center gap-2 text-sm"
        >
            <input
                type="checkbox"
                name="remove_image"
                value="1"
                class="rounded border-border"
            />
            Удалить текущее изображение
        </label>
        <InputError :message="errors.image" />
    </div>

    <div class="grid gap-2">
        <Label for="status">Статус</Label>
        <select
            id="status"
            name="status"
            class="h-10 w-full rounded-md border border-border bg-background px-3 text-sm"
            :defaultValue="statusValue(news)"
        >
            <option value="PUBLISHED" :selected="statusValue(news) === 'PUBLISHED'">
                Опубликовано
            </option>
            <option value="DRAFT" :selected="statusValue(news) === 'DRAFT'">
                Черновик
            </option>
            <option value="HIDDEN" :selected="statusValue(news) === 'HIDDEN'">
                Скрыто
            </option>
            <option value="ARCHIVED" :selected="statusValue(news) === 'ARCHIVED'">
                В архиве
            </option>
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
            :class="areaClass"
            :defaultValue="news?.content ?? ''"
        >{{ news?.content ?? '' }}</textarea>
        <InputError :message="errors.content" />
    </div>
</template>