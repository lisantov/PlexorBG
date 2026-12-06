<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import { computed } from 'vue';
import TaskCommentaryController from '@/actions/App/Http/Controllers/Tasks/CommentaryController';
import TaskLikeController from '@/actions/App/Http/Controllers/Tasks/LikeController';
import SolutionCommentaryController from '@/actions/App/Http/Controllers/Tasks/SolutionCommentaryController';
import SolutionLikeController from '@/actions/App/Http/Controllers/Tasks/SolutionLikeController';
import CommentThread from '@/components/shared/CommentThread.vue';
import LikeButton from '@/components/shared/LikeButton.vue';
import { login } from '@/routes';
import PageLayout from '@/components/layout/PageLayout.vue';
import { formatDateTime } from '@/lib/format';
import { pagePanelClass } from '@/lib/layout';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { edit } from '@/routes/admin/tasks';
import {
    index as tasksIndex,
    show as taskShow,
    solve as taskSolve,
} from '@/routes/tasks';
import type { CommentNode } from '@/types/comment';
import type {
    SolutionSort,
    TaskShowTab,
    TaskSolutionListItem,
} from '@/types/task-solution';
import type { TaskDetail } from '@/types/task-catalog';

type Props = {
    tab: TaskShowTab;
    solution_sort: SolutionSort;
    task: TaskDetail;
    solutions: TaskSolutionListItem[];
    solutions_count: number;
    comments: CommentNode[];
    comments_count: number;
};

const props = defineProps<Props>();

const page = usePage();
const user = computed(() => page.props.auth.user);
const isAdmin = computed(() => page.props.auth.isAdmin);
const commentForm = computed(() =>
    TaskCommentaryController.store.form(props.task.id),
);

const tabHref = (value: TaskShowTab) =>
    taskShow(props.task.id, {
        query: {
            tab: value,
            solution_sort: props.solution_sort,
        },
    });

const tabClass = (active: boolean) => [
    'border-b-2 px-1 pb-2 text-sm transition-colors',
    active
        ? 'border-primary text-primary font-medium'
        : 'border-transparent text-muted-foreground hover:text-foreground',
];

const solutionSortOptions = [
    { value: 'latest', label: 'Сначала новые' },
    { value: 'likes', label: 'По лайкам' },
] as const;

const solutionSortHref = (value: SolutionSort) =>
    taskShow(props.task.id, {
        query: { tab: 'solutions', solution_sort: value },
    });

const solutionSortLabel = computed(
    () =>
        solutionSortOptions.find((o) => o.value === props.solution_sort)
            ?.label ?? 'Сортировка',
);

const solutionCommentForm = (id: string) =>
    SolutionCommentaryController.store.form(id);
</script>

<template>
    <Head :title="task.title" />

    <PageLayout narrow>
        <Link
            :href="tasksIndex()"
            class="mb-6 inline-block text-sm text-muted-foreground hover:text-primary"
        >
            ← Все тренажёры
        </Link>

        <div :class="[pagePanelClass, 'mb-8 space-y-5']">
            <h1 class="text-3xl font-bold tracking-tight lg:text-4xl">
                {{ task.title }}
            </h1>
            <div
                class="flex flex-wrap items-center gap-3 text-sm text-muted-foreground"
            >
                <p>{{ task.description }}</p>
                <LikeButton
                    :likes_count="task.likes_count"
                    :liked="task.liked"
                    :can-like="!!user"
                    :like-form="TaskLikeController.toggle.form(task.id)"
                />
            </div>
        </div>

        <nav class="mb-8 flex flex-wrap gap-6 border-b-2 border-border/80">
            <Link :href="tabHref('task')" :class="tabClass(tab === 'task')">
                Задача
            </Link>
            <Link
                :href="tabHref('solutions')"
                :class="tabClass(tab === 'solutions')"
            >
                Решения ({{ solutions_count }})
            </Link>
            <Link
                :href="tabHref('comments')"
                :class="tabClass(tab === 'comments')"
            >
                Комментарии ({{ comments_count }})
            </Link>
        </nav>

        <div
            v-if="tab === 'task'"
            :class="[pagePanelClass, 'mb-8 space-y-5']"
        >
            <section class="space-y-2">
                <h2 class="text-sm font-medium text-muted-foreground uppercase tracking-wide">
                    Условие
                </h2>
                <div
                    class="rounded-xl border-2 border-border/80 bg-background/50 p-5 text-base leading-relaxed whitespace-pre-wrap"
                >
                    {{ task.content }}
                </div>
            </section>

            <dl
                v-if="task.sample_input || task.sample_output"
                class="grid gap-3 rounded-xl border border-border p-4 text-sm sm:grid-cols-[10rem_1fr]"
            >
                <template v-if="task.sample_input">
                    <dt class="text-muted-foreground">Пример входа</dt>
                    <dd class="font-mono whitespace-pre-wrap">
                        {{ task.sample_input }}
                    </dd>
                </template>
                <template v-if="task.sample_output">
                    <dt class="text-muted-foreground">Пример выхода</dt>
                    <dd class="font-mono whitespace-pre-wrap">
                        {{ task.sample_output }}
                    </dd>
                </template>
            </dl>

            <p class="text-xs text-muted-foreground font-mono">
                Сигнатура решения:
                <span class="text-foreground">solve({{ task.function_parameters }})</span>
            </p>
            <div class="flex flex-wrap items-center gap-3">
                <Button v-if="user" as-child>
                    <Link :href="taskSolve(task.id)">Решить задачу</Link>
                </Button>
                <p v-else class="text-sm text-muted-foreground">
                    <Link :href="login()" class="underline">Войдите</Link>,
                    чтобы решать задачу.
                </p>
                <Link
                    v-if="isAdmin"
                    :href="edit(task.id)"
                    class="text-sm text-muted-foreground underline hover:text-primary"
                >
                    Редактировать
                </Link>
            </div>
        </div>

        <div
            v-else-if="tab === 'solutions'"
            :class="[pagePanelClass, 'space-y-4']"
        >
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
                                    :href="
                                        solutionSortHref(
                                            option.value as SolutionSort,
                                        )
                                    "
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
                        <Link :href="taskSolve(task.id)">Решить снова</Link>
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
                    :href="taskSolve(task.id)"
                    class="ml-1 text-primary underline"
                >
                    Стать первым
                </Link>
            </p>

            <ul
                v-else
                class="divide-y divide-border border border-border text-sm"
            >
                <li
                    v-for="item in solutions"
                    :key="item.id"
                    class="space-y-4 px-4 py-4"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <p class="text-xs text-muted-foreground">
                            <span
                                v-if="item.author"
                                class="font-medium text-foreground"
                                >{{ item.author }}</span
                            >
                            <span class="ml-2">{{
                                formatDateTime(item.created_at)
                            }}</span>
                        </p>
                        <LikeButton
                            :likes_count="item.likes_count"
                            :liked="item.liked"
                            :can-like="!!user"
                            :like-form="
                                SolutionLikeController.toggle.form(item.id)
                            "
                        />
                    </div>
                    <pre
                        class="overflow-x-auto rounded-md border border-border bg-muted/30 p-3 font-mono text-xs whitespace-pre-wrap"
                        >{{ item.code ?? '' }}</pre
                    >
                    <div class="border-t border-border pt-4">
                        <CommentThread
                            section
                            compact
                            preserve-scroll
                            :show-login-prompt="false"
                            :title="`Комментарии (${item.comments_count})`"
                            :comments="item.comments"
                            :comment-form="solutionCommentForm(item.id)"
                            :can-interact="!!user"
                            field-label="Комментарий к решению"
                            :field-id="`solution-comment-${item.id}`"
                        />
                    </div>
                </li>
            </ul>
        </div>

        <div v-else :class="pagePanelClass">
            <CommentThread
                section
                :comments="comments"
                :comment-form="commentForm"
                :can-interact="!!user"
                field-label="Комментарий к тренажёру"
                field-id="task-comment"
            />
        </div>
    </PageLayout>
</template>