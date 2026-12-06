<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import TrainerCommentaryController from '@/actions/App/Http/Controllers/Trainers/CommentaryController';
import TrainerLikeController from '@/actions/App/Http/Controllers/Trainers/LikeController';
import CommentThread from '@/components/comments/CommentThread.vue';
import LikeButton from '@/components/LikeButton.vue';
import PageContainer from '@/components/layout/PageContainer.vue';
import PagePanel from '@/components/layout/PagePanel.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { login } from '@/routes';
import { edit } from '@/routes/admin/trainers';
import {
    index as trainersIndex,
    show as trainerShow,
    solve as trainerSolve,
} from '@/routes/trainers';
import type { CommentNode } from '@/types/comment';
import TrainerSolutionCard from '@/components/trainers/TrainerSolutionCard.vue';
import { ChevronDown } from '@lucide/vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type {
    SolutionSort,
    TrainerShowTab,
    TrainerSolutionListItem,
} from '@/types/trainer-solution';
import type { TrainerDetail } from '@/types/trainer';

type Props = {
    tab: TrainerShowTab;
    solution_sort: SolutionSort;
    trainer: TrainerDetail;
    solutions: TrainerSolutionListItem[];
    solutions_count: number;
    comments: CommentNode[];
    comments_count: number;
};

const props = defineProps<Props>();

const page = usePage();
const user = computed(() => page.props.auth.user);
const isAdmin = computed(() => page.props.auth.isAdmin);
const commentForm = computed(() =>
    TrainerCommentaryController.store.form(props.trainer.id),
);

const tabLinkClass = (active: boolean) => [
    'border-b-2 px-1 pb-2 text-sm transition-colors',
    active
        ? 'border-primary text-primary font-medium'
        : 'border-transparent text-muted-foreground hover:text-foreground',
];

const tabHref = (value: TrainerShowTab) =>
    trainerShow(props.trainer.id, {
        query: {
            tab: value,
            solution_sort: props.solution_sort,
        },
    });

const solutionSortOptions: { value: SolutionSort; label: string }[] = [
    { value: 'latest', label: 'Сначала новые' },
    { value: 'likes', label: 'По лайкам' },
];

const solutionSortLabel = computed(
    () =>
        solutionSortOptions.find((o) => o.value === props.solution_sort)
            ?.label ?? 'Сортировка',
);

const solutionSortHref = (value: SolutionSort) =>
    trainerShow(props.trainer.id, {
        query: { tab: 'solutions', solution_sort: value },
    });

const showTrainerCommentForm = ref(false);
</script>

<template>
    <Head :title="trainer.title" />

    <PageContainer narrow>
        <Link
            :href="trainersIndex()"
            class="mb-6 inline-block text-sm text-muted-foreground hover:text-primary"
        >
            ← Все тренажёры
        </Link>

        <PagePanel class="mb-8 space-y-5">
            <h1 class="text-3xl font-bold tracking-tight lg:text-4xl">
                {{ trainer.title }}
            </h1>
            <div
                class="flex flex-wrap items-center gap-3 text-sm text-muted-foreground"
            >
                <p>{{ trainer.description }}</p>
                <LikeButton
                    :likes_count="trainer.likes_count"
                    :liked="trainer.liked"
                    :can-like="!!user"
                    :like-form="TrainerLikeController.toggle.form(trainer.id)"
                />
            </div>
        </PagePanel>

        <nav class="mb-8 flex flex-wrap gap-6 border-b-2 border-border/80">
            <Link :href="tabHref('task')" :class="tabLinkClass(tab === 'task')">
                Задача
            </Link>
            <Link
                :href="tabHref('solutions')"
                :class="tabLinkClass(tab === 'solutions')"
            >
                Решения ({{ solutions_count }})
            </Link>
            <Link
                :href="tabHref('comments')"
                :class="tabLinkClass(tab === 'comments')"
            >
                Комментарии ({{ comments_count }})
            </Link>
        </nav>

        <PagePanel v-if="tab === 'task'" class="mb-8 space-y-5">
            <section
                class="rounded-xl border-2 border-border/80 bg-background/50 p-5 text-base leading-relaxed whitespace-pre-wrap"
            >
                {{ trainer.content }}
            </section>
            <div class="flex flex-wrap items-center gap-3">
                <Button v-if="user" as-child>
                    <Link :href="trainerSolve(trainer.id)">Решить задачу</Link>
                </Button>
                <p v-else class="text-sm text-muted-foreground">
                    <Link :href="login()" class="underline">Войдите</Link>,
                    чтобы решать задачу.
                </p>
                <Link
                    v-if="isAdmin"
                    :href="edit(trainer.id)"
                    class="text-sm text-muted-foreground underline hover:text-primary"
                >
                    Редактировать
                </Link>
            </div>
        </PagePanel>

        <PagePanel v-else-if="tab === 'solutions'" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-muted-foreground">
                    Все отправленные решения по этому тренажёру.
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <Button
                                variant="outline"
                                size="sm"
                                class="gap-2 border-2"
                            >
                                {{ solutionSortLabel }}
                                <ChevronDown class="size-4 opacity-70" />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" class="min-w-44">
                            <DropdownMenuItem
                                v-for="option in solutionSortOptions"
                                :key="option.value"
                                as-child
                            >
                                <Link
                                    :href="solutionSortHref(option.value)"
                                    preserve-scroll
                                    class="w-full cursor-pointer"
                                    :class="
                                        solution_sort === option.value
                                            ? 'font-medium text-primary'
                                            : ''
                                    "
                                >
                                    {{ option.label }}
                                </Link>
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                    <Button v-if="user" as-child variant="secondary" size="sm">
                        <Link :href="trainerSolve(trainer.id)"
                            >Решить снова</Link
                        >
                    </Button>
                </div>
            </div>

            <p
                v-if="solutions.length === 0"
                class="border border-border px-4 py-8 text-center text-sm text-muted-foreground"
            >
                Пока нет отправленных решений.
                <Link
                    v-if="user"
                    :href="trainerSolve(trainer.id)"
                    class="ml-1 text-primary underline"
                >
                    Стать первым
                </Link>
            </p>

            <ul
                v-else
                class="divide-y divide-border border border-border text-sm"
            >
                <TrainerSolutionCard
                    v-for="item in solutions"
                    :key="item.id"
                    :solution="item"
                    :can-interact="!!user"
                />
            </ul>
        </PagePanel>

        <PagePanel v-else class="space-y-6">
            <CommentThread
                v-if="comments.length"
                :comments="comments"
                :comment-form="commentForm"
                :can-reply="!!user"
                :can-like="!!user"
            />
            <p v-else class="text-sm text-muted-foreground">
                Пока нет комментариев.
            </p>

            <div v-if="user" class="border-t border-border pt-6">
                <Button
                    v-if="!showTrainerCommentForm"
                    type="button"
                    variant="outline"
                    @click="showTrainerCommentForm = true"
                >
                    Написать комментарий
                </Button>

                <Form
                    v-else
                    v-bind="commentForm"
                    reset-on-success
                    class="flex flex-col gap-3"
                    v-slot="{ errors, processing }"
                    @success="showTrainerCommentForm = false"
                >
                    <label class="text-sm font-medium" for="trainer-comment">
                        Комментарий к тренажёру
                    </label>
                    <textarea
                        id="trainer-comment"
                        v-focus
                        name="content"
                        required
                        rows="4"
                        maxlength="2000"
                        class="w-full border border-border bg-background p-2 text-sm"
                        placeholder="Текст комментария"
                    />
                    <InputError :message="errors.content" />
                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="submit"
                            :disabled="processing"
                            class="w-fit"
                        >
                            Отправить
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            @click="showTrainerCommentForm = false"
                        >
                            Отмена
                        </Button>
                    </div>
                </Form>
            </div>
            <p
                v-else
                class="border-t border-border pt-6 text-sm text-muted-foreground"
            >
                <Link :href="login()" class="underline">Войдите</Link>, чтобы
                оставить комментарий.
            </p>
        </PagePanel>
    </PageContainer>
</template>
