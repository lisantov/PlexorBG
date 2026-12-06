<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import SolveController from '@/actions/App/Http/Controllers/Tasks/SolveController';
import CodeFunctionEditor from '@/components/forms/CodeFunctionEditor.vue';
import PageLayout from '@/components/layout/PageLayout.vue';
import { pagePanelClass } from '@/lib/layout';
import { Button } from '@/components/ui/button';
import { show as taskShow, index as tasksIndex } from '@/routes/tasks';

type SessionPayload = {
    id: string;
    code: string;
};

type SolveTask = {
    id: string;
    title: string;
    description: string;
    content: string;
    function_parameters: string;
    sample_input: string | null;
    sample_output: string;
    signature_open: string;
    signature_close: string;
};

type Props = {
    task: SolveTask;
    session: SessionPayload;
};

const props = defineProps<Props>();

const code = ref(props.session.code);
const busy = ref(false);

const postWithCode = (url: string, onSuccess?: () => void) => {
    busy.value = true;
    router.post(
        url,
        { code: code.value },
        {
            preserveScroll: true,
            onFinish: () => {
                busy.value = false;
            },
            onSuccess: (page) => {
                const payload = page.props.session as
                    | SessionPayload
                    | undefined;
                if (payload) {
                    code.value = payload.code;
                }
                onSuccess?.();
            },
        },
    );
};

const submitSolution = () =>
    postWithCode(SolveController.submit.url(props.task.id));
const finishSession = () => {
    busy.value = true;
    router.post(
        SolveController.finish.url(props.task.id),
        { code: code.value },
        {
            onFinish: () => {
                busy.value = false;
            },
        },
    );
};
const resetSolution = () => {
    busy.value = true;
    router.post(
        SolveController.reset.url(props.task.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                busy.value = false;
            },
            onSuccess: () => {
                code.value = '';
            },
        },
    );
};
</script>

<template>
    <Head :title="`Решение: ${task.title}`" />

    <PageLayout>
        <div class="mb-6 flex flex-wrap items-center gap-4 text-sm">
            <Link
                :href="tasksIndex()"
                class="text-muted-foreground hover:text-primary"
            >
                ← Все тренажёры
            </Link>
            <Link
                :href="taskShow(task.id)"
                class="text-muted-foreground hover:text-primary"
            >
                К странице задачи
            </Link>
        </div>

        <div class="grid min-h-[calc(100vh-12rem)] gap-6 lg:grid-cols-2">
            <div :class="[pagePanelClass, 'flex flex-col gap-6']">
                <div class="space-y-3">
                    <h1 class="text-2xl font-bold tracking-tight lg:text-3xl">
                        {{ task.title }}
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        {{ task.description }}
                    </p>
                </div>

                <section
                    class="max-h-[40vh] flex-1 overflow-y-auto rounded-xl border-2 border-border/80 bg-background/50 p-4 text-sm leading-relaxed whitespace-pre-wrap lg:max-h-none"
                >
                    {{ task.content }}
                </section>

                <dl
                    v-if="task.sample_input || task.sample_output"
                    class="grid gap-2 rounded-md border border-border p-3 text-sm"
                >
                    <template v-if="task.sample_input">
                        <dt class="text-muted-foreground text-xs uppercase">
                            Пример входа
                        </dt>
                        <dd class="font-mono whitespace-pre-wrap">
                            {{ task.sample_input }}
                        </dd>
                    </template>
                    <template v-if="task.sample_output">
                        <dt class="text-muted-foreground text-xs uppercase">
                            Пример выхода
                        </dt>
                        <dd class="font-mono whitespace-pre-wrap">
                            {{ task.sample_output }}
                        </dd>
                    </template>
                </dl>

                <div class="flex flex-col gap-3 border-t border-border pt-4">
                    <Button
                        type="button"
                        :disabled="busy"
                        @click="submitSolution"
                    >
                        Отправить решение
                    </Button>
                    <Button
                        type="button"
                        variant="secondary"
                        :disabled="busy"
                        @click="finishSession"
                    >
                        Завершить сессию
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="busy"
                        @click="resetSolution"
                    >
                        Сбросить решение
                    </Button>
                </div>
            </div>

            <div
                :class="[
                    pagePanelClass,
                    'flex min-h-[28rem] flex-col gap-0 !p-4 lg:min-h-0',
                ]"
            >
                <CodeFunctionEditor
                    v-model="code"
                    name="code"
                    id="solution-code"
                    label="Код решения"
                    :parameters="task.function_parameters"
                    hint="Меняйте только тело между фигурными скобками — объявление solve задано тренажёром."
                    :rows="16"
                />
            </div>
        </div>
    </PageLayout>
</template>