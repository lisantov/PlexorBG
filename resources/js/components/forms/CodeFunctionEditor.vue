<script setup lang="ts">
import { computed } from 'vue';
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
                :id="id"
                :name="name"
                v-model="body"
                :rows="rows"
                :required="required"
                class="w-full resize-y border-0 bg-background px-3 py-2 font-mono text-sm leading-relaxed focus:ring-0 focus:outline-none"
                spellcheck="false"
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