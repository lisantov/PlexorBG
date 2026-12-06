<script setup lang="ts">
import { computed, nextTick, ref } from 'vue';
import InputError from '@/components/forms/InputError.vue';
import { Label } from '@/components/ui/label';
import { closingLine, normalizeParameters, openingLine } from '@/lib/taskSolutionCode';

type Props = {
    parameters: string;
    modelValue?: string;
    name?: string;
    id?: string;
    label?: string;
    hint?: string;
    rows?: number;
    readonly?: boolean;
    required?: boolean;
    error?: string;
};

const props = withDefaults(defineProps<Props>(), {
    modelValue: '',
    name: 'reference_code',
    id: 'reference_code',
    label: 'Тело функции solve',
    hint: undefined,
    rows: 8,
    readonly: false,
    required: false,
    error: undefined,
});

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const openLine = computed(() =>
    openingLine(normalizeParameters(props.parameters)),
);
const closeLine = computed(() => closingLine());

const body = computed({
    get: () => props.modelValue,
    set: (value: string) => emit('update:modelValue', value),
});

const textareaRef = ref<HTMLTextAreaElement | null>(null);
const indentUnit = '    ';

const applyEditorValue = (el: HTMLTextAreaElement, value: string, cursor: number) => {
    body.value = value;
    void nextTick(() => {
        el.selectionStart = cursor;
        el.selectionEnd = cursor;
    });
};

const insertAtCursor = (el: HTMLTextAreaElement, text: string) => {
    const start = el.selectionStart;
    const end = el.selectionEnd;
    const value = el.value;
    const next = value.slice(0, start) + text + value.slice(end);
    applyEditorValue(el, next, start + text.length);
};

const insertNewlineWithIndent = (el: HTMLTextAreaElement) => {
    const start = el.selectionStart;
    const end = el.selectionEnd;
    const value = el.value;
    const before = value.slice(0, start);
    const after = value.slice(end);
    const lineStart = before.lastIndexOf('\n') + 1;
    const currentLine = before.slice(lineStart);
    const indent = currentLine.match(/^\s*/)?.[0] ?? '';
    const extra = /\{\s*$/.test(currentLine) ? indentUnit : '';
    const insert = `\n${indent}${extra}`;

    applyEditorValue(el, before + insert + after, start + insert.length);
};

const onEditorKeydown = (event: KeyboardEvent) => {
    const el = textareaRef.value;
    if (!el || props.readonly) {
        return;
    }

    if (event.key === 'Tab') {
        event.preventDefault();
        insertAtCursor(el, indentUnit);
        return;
    }

    if (event.key === 'Enter') {
        event.preventDefault();
        insertNewlineWithIndent(el);
    }
};
</script>

<template>
    <div class="grid gap-2">
        <Label :for="id">{{ label }}</Label>
        <p v-if="hint" class="text-xs text-muted-foreground">{{ hint }}</p>

        <div class="overflow-hidden rounded-md border border-border">
            <pre
                class="border-b border-border bg-muted/60 px-3 py-2 font-mono text-sm select-none"
                aria-hidden="true"
                >{{ openLine }}</pre
            >
            <textarea
                v-if="!readonly"
                ref="textareaRef"
                :id="id"
                :name="name"
                v-model="body"
                :rows="rows"
                :required="required"
                class="w-full resize-y border-0 bg-background px-3 py-2 font-mono text-sm leading-relaxed whitespace-pre focus:ring-0 focus:outline-none"
                spellcheck="false"
                @keydown="onEditorKeydown"
            />
            <pre
                v-else
                class="min-h-[6rem] whitespace-pre-wrap bg-background px-3 py-2 font-mono text-sm"
                >{{ modelValue }}</pre
            >
            <pre
                class="border-t border-border bg-muted/60 px-3 py-2 font-mono text-sm select-none"
                aria-hidden="true"
                >{{ closeLine }}</pre
            >
        </div>

        <InputError :message="error" />
    </div>
</template>