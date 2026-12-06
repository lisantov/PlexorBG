<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import NewsLikeController from '@/actions/App/Http/Controllers/News/LikeController';
import TaskLikeController from '@/actions/App/Http/Controllers/Tasks/LikeController';
import LikeButton from '@/components/shared/LikeButton.vue';
import { formatDateOnly } from '@/lib/format';
import { edit as editNews } from '@/routes/admin/news';
import { edit as editTask } from '@/routes/admin/tasks';
import { show as showNews } from '@/routes/news';
import { show as showTask } from '@/routes/tasks';
import type { NewsListItem } from '@/types/news';
import type { TaskListItem } from '@/types/task-catalog';

defineProps<{
    kind: 'news' | 'task';
    news?: NewsListItem;
    task?: TaskListItem;
    canLike: boolean;
    showAdminLink: boolean;
}>();
</script>

<template>
    <article
        v-if="kind === 'news' && news"
        class="flex flex-col overflow-hidden rounded-2xl border-2 border-border/80 bg-card/50 shadow-lg transition hover:border-primary/40"
    >
        <Link
            v-if="news.image_url"
            :href="showNews(news.id)"
            class="block aspect-[16/10] overflow-hidden border-b border-border/60"
        >
            <img
                :src="news.image_url"
                :alt="news.title"
                class="size-full object-cover transition hover:scale-105"
            />
        </Link>
        <div class="flex flex-1 flex-col gap-3 p-5 text-sm">
            <div
                class="flex flex-wrap items-start justify-between gap-2"
            >
                <div class="space-y-1">
                    <Link
                        :href="showNews(news.id)"
                        class="text-lg font-semibold underline-offset-4 hover:text-primary hover:underline"
                    >
                        {{ news.title }}
                    </Link>
                    <p class="text-xs text-muted-foreground">
                        <span v-if="news.author">{{ news.author }}</span>
                        <span v-if="news.created_at" class="ml-2">
                            {{ formatDateOnly(news.created_at) }}
                        </span>
                        <span
                            v-if="news.comments_count !== undefined"
                            class="ml-2"
                        >
                            · {{ news.comments_count }} комм.
                        </span>
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <LikeButton
                        :likes_count="news.likes_count"
                        :liked="news.liked"
                        :can-like="canLike"
                        :like-form="NewsLikeController.toggle.form(news.id)"
                    />
                    <Link
                        v-if="showAdminLink"
                        :href="editNews(news.id)"
                        class="text-xs text-muted-foreground underline"
                    >
                        Изменить
                    </Link>
                </div>
            </div>
            <p
                class="line-clamp-4 flex-1 leading-relaxed whitespace-pre-wrap text-muted-foreground"
            >
                {{ news.content }}
            </p>
        </div>
    </article>

    <article
        v-else-if="task"
        class="flex flex-col rounded-2xl border-2 border-border/80 bg-card/50 p-6 shadow-lg transition hover:border-primary/40"
    >
        <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
            <Link
                :href="showTask(task.id)"
                class="text-lg font-semibold underline-offset-4 hover:text-primary hover:underline"
            >
                {{ task.title }}
            </Link>
            <div class="flex items-center gap-3">
                <LikeButton
                    :likes_count="task.likes_count"
                    :liked="task.liked"
                    :can-like="canLike"
                    :like-form="TaskLikeController.toggle.form(task.id)"
                />
                <Link
                    v-if="showAdminLink"
                    :href="editTask(task.id)"
                    class="text-xs text-muted-foreground underline"
                >
                    Изменить
                </Link>
            </div>
        </div>
        <p
            class="mb-4 flex-1 text-sm leading-relaxed text-muted-foreground"
        >
            {{ task.description }}
        </p>
        <p class="text-xs text-muted-foreground">
            <span v-if="task.comments_count !== undefined">
                {{ task.comments_count }} комм.
            </span>
        </p>
    </article>
</template>