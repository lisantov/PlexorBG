<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import AdminTrainerApplicationController from '@/actions/App/Http/Controllers/Admin/TrainerApplicationController';
import ModerationTrainerApplicationController from '@/actions/App/Http/Controllers/TrainerApplicationModerationController';
import InputError from '@/components/InputError.vue';
import PageContainer from '@/components/layout/PageContainer.vue';
import PagePanel from '@/components/layout/PagePanel.vue';
import PageTitle from '@/components/layout/PageTitle.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { computed } from 'vue';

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
        ? ModerationTrainerApplicationController
        : AdminTrainerApplicationController,
);

const rejectApplication = () => {
    router.post(applicationActions.value.reject.url(props.application.id));
};

const formatDate = (value: string | null) =>
    value ? new Date(value).toLocaleString() : '—';
</script>

<template>
    <Head :title="`Заявка: ${application.title}`" />

    <PageContainer narrow>
        <PageTitle
            :title="application.title"
            description="Просмотр заявки на тренажёр."
        />

        <PagePanel class="mb-6 space-y-4 text-sm">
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
                <dd>{{ formatDate(application.created_at) }}</dd>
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
        </PagePanel>

        <PagePanel class="space-y-6">
            <Form
                v-bind="applicationActions.approve.form(application.id)"
                class="space-y-4"
                v-slot="{ errors, processing }"
            >
                <p class="text-xs text-muted-foreground">
                    При необходимости поправьте эталоны перед публикацией —
                    можно оставить как в заявке.
                </p>

                <div class="grid gap-2">
                    <Label for="reference_code"
                        >Эталонное решение (код)
                        <span class="font-normal text-muted-foreground"
                            >(необязательно)</span
                        ></Label
                    >
                    <textarea
                        id="reference_code"
                        name="reference_code"
                        rows="10"
                        class="w-full rounded-md border border-border bg-background p-2 font-mono text-sm"
                        >{{ application.reference_code }}</textarea>
                    <InputError :message="errors.reference_code" />
                </div>

                <div class="grid gap-2">
                    <Label for="answer"
                        >Эталонный ответ
                        <span class="font-normal text-muted-foreground"
                            >(необязательно)</span
                        ></Label
                    >
                    <textarea
                        id="answer"
                        name="answer"
                        rows="4"
                        class="w-full rounded-md border border-border bg-background p-2 font-mono text-sm"
                        >{{ application.answer }}</textarea>
                    <InputError :message="errors.answer" />
                </div>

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
        </PagePanel>
    </PageContainer>
</template>
