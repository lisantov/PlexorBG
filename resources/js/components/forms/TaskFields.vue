<script setup lang="ts">
import InputError from '@/components/forms/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export type TaskFieldValues = {
    title?: string;
    description?: string;
    content?: string;
    reference_code?: string;
    answer?: string;
    status?: string;
};

type Props = {
    errors: Partial<Record<keyof TaskFieldValues, string | undefined>>;
    values?: TaskFieldValues;
    variant?: 'full' | 'approval';
    requireReference?: boolean;
    showStatus?: boolean;
};

withDefaults(defineProps<Props>(), {
    variant: 'full',
    requireReference: false,
    showStatus: false,
    values: undefined,
});

const areaClass =
    'w-full rounded-md border border-border bg-background p-3 text-sm';
const monoAreaClass = `${areaClass} font-mono`;
</script>

<template>
    <template v-if="variant === 'approval'">
        <p class="text-xs text-muted-foreground">
            При необходимости поправьте эталоны перед публикацией — можно
            оставить как в заявке.
        </p>

        <div class="grid gap-2">
            <Label for="reference_code">
                Эталонное решение (код)
                <span class="font-normal text-muted-foreground"
                    >(необязательно)</span
                >
            </Label>
            <textarea
                id="reference_code"
                name="reference_code"
                rows="10"
                :class="monoAreaClass"
                >{{ values?.reference_code ?? '' }}</textarea
            >
            <InputError :message="errors.reference_code" />
        </div>

        <div class="grid gap-2">
            <Label for="answer">
                Эталонный ответ
                <span class="font-normal text-muted-foreground"
                    >(необязательно)</span
                >
            </Label>
            <textarea id="answer" name="answer" rows="4" :class="monoAreaClass">{{
                values?.answer ?? ''
            }}</textarea>
            <InputError :message="errors.answer" />
        </div>
    </template>

    <template v-else>
        <div class="grid gap-2">
            <Label for="title">Название</Label>
            <Input
                id="title"
                name="title"
                required
                maxlength="255"
                :default-value="values?.title"
            />
            <InputError :message="errors.title" />
        </div>

        <div class="grid gap-2">
            <Label for="description">Краткое описание</Label>
            <Input
                id="description"
                name="description"
                required
                maxlength="255"
                :default-value="values?.description"
            />
            <InputError :message="errors.description" />
        </div>

        <div class="grid gap-2">
            <Label for="content">Условие / задание</Label>
            <textarea
                id="content"
                name="content"
                required
                rows="10"
                :class="areaClass"
                :default-value="values?.content"
            />
            <InputError :message="errors.content" />
        </div>

        <div class="grid gap-2">
            <Label for="reference_code">Эталонное решение (код)</Label>
            <p class="text-xs text-muted-foreground">
                <slot name="reference-hint">
                    Необязательно для публикации администратором.
                </slot>
            </p>
            <textarea
                id="reference_code"
                name="reference_code"
                :required="requireReference"
                rows="8"
                :class="monoAreaClass"
                :default-value="values?.reference_code"
            />
            <InputError :message="errors.reference_code" />
        </div>

        <div class="grid gap-2">
            <Label for="answer">Эталонный ответ</Label>
            <p class="text-xs text-muted-foreground">
                <slot name="answer-hint">
                    Не показывается пользователям — для проверки решений.
                </slot>
            </p>
            <textarea
                id="answer"
                name="answer"
                required
                rows="4"
                :class="monoAreaClass"
                :default-value="values?.answer"
            />
            <InputError :message="errors.answer" />
        </div>

        <div v-if="showStatus" class="grid gap-2">
            <Label for="status">Статус</Label>
            <select
                id="status"
                name="status"
                class="h-10 w-full rounded-md border border-border bg-background px-3 text-sm"
                :default-value="values?.status ?? 'APPROVED'"
            >
                <option value="APPROVED">Опубликован</option>
                <option value="CREATED">На рассмотрении</option>
                <option value="REJECTED">Отклонён</option>
                <option value="ARCHIVED">В архиве</option>
            </select>
            <InputError :message="errors.status" />
        </div>
    </template>
</template>