<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';
import AdminTaskApplicationController from '@/actions/App/Http/Controllers/Admin/TaskApplicationController';
import ModerationTaskApplicationController from '@/actions/App/Http/Controllers/TaskApplicationModerationController';
import TaskFields from '@/components/forms/TaskFields.vue';
import PageLayout from '@/components/layout/PageLayout.vue';
import { pagePanelClass } from '@/lib/layout';
import { formatDateTime } from '@/lib/format';
import { Button } from '@/components/ui/button';

type Application = {
    id: string;
    title: string;
    description: string;
    content: string;
    reference_code: string;
    answer: string;
    author_login: string | null;
    author_email: string | null;
    created_at: string | null;
};

type Props = {
    application: Application;
    applicationsListHref: string;
    useModerationRoutes?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    useModerationRoutes: false,
});

const applicationActions = computed(() =>
    props.useModerationRoutes
        ? ModerationTaskApplicationController
        : AdminTaskApplicationController,
);

const rejectApplication = () => {
    router.post(applicationActions.value.reject.url(props.application.id));
};

</script>

<template>
    <Head :title="`Заявка: ${application.title}`" />

    <PageLayout narrow :title="application.title" description="Просмотр заявки на тренажёр.">
        <div :class="[pagePanelClass, 'mb-6 space-y-4 text-sm']">
            <dl class="grid gap-3 sm:grid-cols-[8rem_1fr]">
                <dt class="text-muted-foreground">Автор</dt>
                <dd>
                    {{ application.author_login ?? '—' }}
                    <span
                        v-if="application.author_email"
                        class="text-muted-foreground"
                    >
                        ({{ application.author_email }})
                    </span>
                </dd>
                <dt class="text-muted-foreground">Дата</dt>
                <dd>{{ formatDateTime(application.created_at) }}</dd>
                <dt class="text-muted-foreground">Описание</dt>
                <dd>{{ application.description }}</dd>
            </dl>

            <div>
                <p
                    class="mb-2 text-xs tracking-wide text-muted-foreground uppercase"
                >
                    Условие
                </p>
                <pre
                    class="rounded-md border border-border bg-muted/30 p-4 font-sans text-sm whitespace-pre-wrap"
                    >{{ application.content }}</pre>
            </div>

            <div>
                <p
                    class="mb-2 text-xs tracking-wide text-muted-foreground uppercase"
                >
                    Эталонное решение (код)
                </p>
                <pre
                    class="overflow-x-auto rounded-md border border-border bg-muted/30 p-4 font-mono text-sm"
                    >{{ application.reference_code }}</pre>
            </div>

            <div>
                <p
                    class="mb-2 text-xs tracking-wide text-muted-foreground uppercase"
                >
                    Эталонный ответ
                </p>
                <pre
                    class="rounded-md border border-border bg-muted/30 p-4 font-mono text-sm whitespace-pre-wrap"
                    >{{ application.answer }}</pre>
            </div>
        </div>

        <div :class="[pagePanelClass, 'space-y-6']">
            <Form
                v-bind="applicationActions.approve.form(application.id)"
                class="space-y-4"
                v-slot="{ errors, processing }"
            >
                <TaskFields
                    variant="approval"
                    :errors="errors"
                    :values="{
                        reference_code: application.reference_code,
                        answer: application.answer,
                    }"
                />

                <div class="flex flex-wrap gap-3 border-t border-border pt-6">
                    <Button type="submit" :disabled="processing">
                        Одобрить и опубликовать
                    </Button>

                    <Button
                        type="button"
                        variant="destructive"
                        :disabled="processing"
                        @click="rejectApplication"
                    >
                        Отклонить заявку
                    </Button>

                    <Button as-child variant="outline">
                        <Link :href="applicationsListHref">
                            Назад к заявкам
                        </Link>
                    </Button>
                </div>
            </Form>
        </div>
    </PageLayout>
</template>