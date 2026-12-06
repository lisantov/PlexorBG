<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onUnmounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import SolveController from '@/actions/App/Http/Controllers/Tasks/SolveController';
import CodeFunctionEditor from '@/components/forms/CodeFunctionEditor.vue';
import PageLayout from '@/components/layout/PageLayout.vue';
import { pagePanelClass } from '@/lib/layout';
import { Button } from '@/components/ui/button';
import { show as taskShow, index as tasksIndex } from '@/routes/tasks';

type VerificationTest = {
    name: string;
    status: string;
    message: string | null;
};

type VerificationReport = {
    passed: boolean;
    summary: string | null;
    tests: VerificationTest[];
    raw_log?: string | null;
};

type SessionPayload = {
    id: string;
    code: string;
    status: string;
    verification_status:
        | 'none'
        | 'pending'
        | 'running'
        | 'passed'
        | 'failed'
        | 'error';
    verification_report: VerificationReport | null;
    verification_checked_at: string | null;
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

type PollResponse = {
    redirect?: string;
    toast?: { type: 'success'; message: string };
    session?: SessionPayload | null;
};

const props = defineProps<Props>();

const code = ref(props.session.code);
const busy = ref(false);
const verificationStatus = ref(props.session.verification_status);
const verificationReport = ref(props.session.verification_report);
const verificationCheckedAt = ref(props.session.verification_checked_at);

const isVerifying = computed(() =>
    ['pending', 'running'].includes(verificationStatus.value),
);

const failedTests = computed(() => {
    const report = verificationReport.value;
    if (!report?.tests?.length) {
        return [];
    }

    return report.tests.filter((test) => test.status !== 'passed');
});

let pollTimer: ReturnType<typeof setInterval> | null = null;

const stopPolling = () => {
    if (pollTimer !== null) {
        clearInterval(pollTimer);
        pollTimer = null;
    }
};

const applySessionSnapshot = (session: SessionPayload) => {
    verificationStatus.value = session.verification_status;
    verificationReport.value = session.verification_report;
    verificationCheckedAt.value = session.verification_checked_at;

    if (session.id === props.session.id && session.code !== '') {
        code.value = session.code;
    }
};

const pollVerification = async () => {
    try {
        const response = await fetch(`/tasks/${props.task.id}/solve/poll`, {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            return;
        }

        const data = (await response.json()) as PollResponse;

        if (data.redirect) {
            stopPolling();
            if (data.toast?.message) {
                toast.success(data.toast.message);
            }
            router.visit(data.redirect);

            return;
        }

        if (data.session) {
            applySessionSnapshot(data.session);
        }
    } catch {
        // Следующий poll повторит запрос.
    }
};

const startPolling = () => {
    if (pollTimer !== null) {
        return;
    }

    void pollVerification();
    pollTimer = setInterval(() => {
        void pollVerification();
    }, 2500);
};

watch(
    () => props.session,
    (session) => {
        verificationStatus.value = session.verification_status;
        verificationReport.value = session.verification_report;
        verificationCheckedAt.value = session.verification_checked_at;
        code.value = session.code;
    },
    { deep: true },
);

watch(
    verificationStatus,
    (status) => {
        if (status === 'pending' || status === 'running') {
            startPolling();
            return;
        }

        stopPolling();
    },
    { immediate: true },
);

onUnmounted(stopPolling);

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
                const payload = page.props.session as SessionPayload | undefined;
                if (payload) {
                    applySessionSnapshot(payload);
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

                <div
                    v-if="isVerifying"
                    class="rounded-md border border-primary/30 bg-primary/5 p-3 text-sm text-primary"
                    role="status"
                >
                    Идёт проверка решения… Дождитесь результатов автотестов.
                </div>

                <div
                    v-else-if="
                        verificationStatus === 'failed' ||
                        verificationStatus === 'error'
                    "
                    class="max-w-full space-y-3 overflow-hidden rounded-md border border-destructive/40 bg-destructive/5 p-3 text-sm"
                >
                    <p class="font-medium text-destructive">
                        {{
                            verificationStatus === 'error'
                                ? 'Не удалось выполнить проверку'
                                : 'Решение не прошло автотесты'
                        }}
                    </p>
                    <p
                        v-if="verificationReport?.summary"
                        class="break-words text-sm leading-relaxed text-foreground"
                    >
                        {{ verificationReport.summary }}
                    </p>
                    <p v-else class="text-sm text-muted-foreground">
                        Смотрите список тестов и блок «Подробности запуска»
                        ниже.
                    </p>
                    <ul v-if="failedTests.length" class="space-y-2 text-xs">
                        <li
                            v-for="test in failedTests"
                            :key="test.name"
                            class="max-w-full overflow-hidden rounded border border-border/80 bg-background/80 p-2"
                        >
                            <div class="break-words font-medium">
                                {{ test.name }}
                            </div>
                            <pre
                                v-if="test.message"
                                class="mt-1 max-h-48 overflow-y-auto font-mono text-xs break-words whitespace-pre-wrap text-muted-foreground"
                                >{{ test.message }}</pre
                            >
                        </li>
                    </ul>
                    <details
                        v-if="verificationReport?.raw_log"
                        :open="failedTests.length === 0"
                        class="rounded border border-border/80 bg-background/60 p-2 text-xs"
                    >
                        <summary
                            class="cursor-pointer select-none font-medium text-muted-foreground"
                        >
                            Подробности запуска (технический лог)
                        </summary>
                        <pre
                            class="mt-2 max-h-48 overflow-y-auto font-mono break-words whitespace-pre-wrap text-muted-foreground"
                            >{{ verificationReport.raw_log }}</pre
                        >
                    </details>
                </div>

                <div class="flex flex-col gap-3 border-t border-border pt-4">
                    <Button
                        type="button"
                        :disabled="busy || isVerifying"
                        @click="submitSolution"
                    >
                        Отправить решение
                    </Button>
                    <Button
                        type="button"
                        variant="secondary"
                        :disabled="busy || isVerifying"
                        @click="finishSession"
                    >
                        Завершить сессию
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="busy || isVerifying"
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