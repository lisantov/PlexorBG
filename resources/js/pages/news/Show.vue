<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import CommentaryController from '@/actions/App/Http/Controllers/News/CommentaryController';
import NewsLikeController from '@/actions/App/Http/Controllers/News/LikeController';
import CommentThread from '@/components/shared/CommentThread.vue';
import LikeButton from '@/components/shared/LikeButton.vue';
import PageLayout from '@/components/layout/PageLayout.vue';
import { pagePanelClass } from '@/lib/layout';
import { formatDateTime } from '@/lib/format';
import { edit } from '@/routes/admin/news';
import { index as newsIndex } from '@/routes/news';
import type { CommentNode } from '@/types/comment';
import type { NewsDetail } from '@/types/news';

type Props = {
    news: NewsDetail;
    comments: CommentNode[];
    comments_count: number;
};

const props = defineProps<Props>();

const page = usePage();
const user = computed(() => page.props.auth.user);
const isAdmin = computed(() => page.props.auth.isAdmin);
const commentForm = computed(() =>
    CommentaryController.store.form(props.news.id),
);
</script>

<template>
    <Head :title="news.title" />

    <PageLayout narrow>
        <Link
            :href="newsIndex()"
            class="mb-6 inline-block text-sm text-muted-foreground hover:text-primary"
        >
            ← Все новости
        </Link>

        <div :class="[pagePanelClass, 'mb-8 space-y-5']">
            <h1 class="text-3xl font-bold tracking-tight lg:text-4xl">
                {{ news.title }}
            </h1>
            <div
                class="flex flex-wrap items-center gap-3 text-xs text-muted-foreground"
            >
                <span v-if="news.author">{{ news.author }}</span>
                <span v-if="news.created_at">
                    {{ formatDateTime(news.created_at) }}
                </span>
                <LikeButton
                :likes_count="news.likes_count"
                :liked="news.liked"
                :can-like="!!user"
                :like-form="NewsLikeController.toggle.form(news.id)"
            />
            </div>
            <img
                v-if="news.image_url"
                :src="news.image_url"
                :alt="news.title"
                class="max-h-[28rem] w-full rounded-xl border-2 border-border/80 object-cover"
            />
            <p class="text-base leading-relaxed whitespace-pre-wrap">
                {{ news.content }}
            </p>
            <Link
                v-if="isAdmin"
                :href="edit(news.id)"
                class="text-sm text-muted-foreground underline hover:text-primary"
            >
                Редактировать
            </Link>
        </div>

        <div :class="pagePanelClass">
            <CommentThread
                section
                :title="`Комментарии (${comments_count})`"
                :comments="comments"
                :comment-form="commentForm"
                :can-interact="!!user"
                field-label="Комментарий к новости"
                field-id="news-comment"
            />
        </div>
    </PageLayout>
</template>