<script setup lang="ts">
import CodeFunctionEditor from '@/components/forms/CodeFunctionEditor.vue';
import InputError from '@/components/forms/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { computed, ref, watch } from 'vue';
import { normalizeParameters } from '@/lib/taskSolutionCode';

export type TaskFieldValues = {
    title?: string;
    description?: string;
    content?: string;
    function_parameters?: string;
    sample_input?: string | null;
    reference_code?: string;
    answer?: string;
    status?: string;
};

type Props = {
    errors: Partial<Record<string, string | undefined>>;
    values?: TaskFieldValues;
    variant?: 'full' | 'approval';
    requireReference?: boolean;
    showStatus?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    variant: 'full',
    requireReference: false,
    showStatus: false,
    values: undefined,
});

const functionParameters = ref(
    normalizeParameters(props.values?.function_parameters ?? 'input'),
);

watch(
    () => props.values?.function_parameters,
    (value) => {
        if (value !== undefined) {
            functionParameters.value = normalizeParameters(value);
        }
    },
);

const signatureParameters = computed(() =>
    functionParameters.value.trim() === ''
        ? 'input'
        : functionParameters.value,
);

const areaClass =
    'w-full rounded-md border border-border bg-background p-3 text-sm';
</script>

<template>
    <template v-if="variant === 'approval'">
        <p class="text-xs text-muted-foreground">
            Сигнатура <code class="text-xs">solve</code> и примеры ввода/вывода
            задаются ниже. В коде редактируется только тело функции.
        </p>

        <div class="grid gap-2">
            <Label for="function_parameters">Параметры функции</Label>
            <Input
                id="function_parameters"
                v-model="functionParameters"
                name="function_parameters"
                placeholder="a, b"
                class="font-mono"
            />
            <InputError :message="errors.function_parameters" />
        </div>

        <div class="grid gap-2">
            <Label for="sample_input">Пример входных данных</Label>
            <textarea
                id="sample_input"
                name="sample_input"
                rows="3"
                :class="areaClass"
            >{{ values?.sample_input ?? '' }}</textarea>
            <InputError :message="errors.sample_input" />
        </div>

        <CodeFunctionEditor
            :parameters="signatureParameters"
            :model-value="values?.reference_code ?? ''"
            label="Тело эталонного решения"
            hint="Без export function — только строки внутри фигурных скобок."
            :rows="10"
            :error="errors.reference_code"
        />

        <div class="grid gap-2">
            <Label for="answer">Пример выходных данных</Label>
            <textarea id="answer" name="answer" rows="4" :class="areaClass">{{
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
            <Label for="function_parameters">Параметры функции solve</Label>
            <p class="text-xs text-muted-foreground">
                Имена через запятую, например: <code>a, b</code> или
                <code>input</code>.
            </p>
            <Input
                id="function_parameters"
                v-model="functionParameters"
                name="function_parameters"
                required
                placeholder="input"
                class="font-mono"
            />
            <InputError :message="errors.function_parameters" />
        </div>

        <div class="grid gap-2">
            <Label for="sample_input">Пример входных данных</Label>
            <p class="text-xs text-muted-foreground">
                Для модератора и генерации автотестов (не показывается при
                решении как ответ).
            </p>
            <textarea
                id="sample_input"
                name="sample_input"
                rows="3"
                :class="areaClass"
                :default-value="values?.sample_input ?? ''"
            />
            <InputError :message="errors.sample_input" />
        </div>

        <CodeFunctionEditor
            :parameters="signatureParameters"
            :model-value="values?.reference_code ?? ''"
            label="Тело эталонного решения"
            :required="requireReference"
            :rows="8"
            :error="errors.reference_code"
        />
        <p v-if="$slots['reference-hint']" class="text-xs text-muted-foreground -mt-1">
            <slot name="reference-hint" />
        </p>

        <div class="grid gap-2">
            <Label for="answer">Пример выходных данных</Label>
            <p class="text-xs text-muted-foreground">
                <slot name="answer-hint">
                    Ожидаемый результат для примера входа (и для ИИ-тестов).
                </slot>
            </p>
            <textarea
                id="answer"
                name="answer"
                required
                rows="4"
                :class="areaClass"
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