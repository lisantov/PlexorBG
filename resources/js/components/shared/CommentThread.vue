<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import CommentaryLikeController from '@/actions/App/Http/Controllers/Commentary/LikeController';
import InputError from '@/components/forms/InputError.vue';
import LikeButton from '@/components/shared/LikeButton.vue';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/format';
import { login } from '@/routes';
import type { CommentNode } from '@/types/comment';
import type { FormBindingProps } from '@/types/form';

type Props = {
    comments: CommentNode[];
    commentForm: FormBindingProps;
    canReply?: boolean;
    canLike?: boolean;
    canInteract?: boolean;
    depth?: number;
    section?: boolean;
    title?: string;
    compact?: boolean;
    preserveScroll?: boolean;
    showLoginPrompt?: boolean;
    fieldLabel?: string;
    fieldId?: string;
};

const props = withDefaults(defineProps<Props>(), {
    depth: 0,
    canLike: false,
    section: false,
    compact: false,
    preserveScroll: false,
    showLoginPrompt: true,
    fieldLabel: 'Комментарий',
    fieldId: 'root-comment',
});

const replyToId = ref<string | null>(null);
const showRootForm = ref(false);

const mayReply = () => props.canInteract ?? props.canReply ?? false;
const mayLike = () => props.canInteract ?? props.canLike ?? false;

function toggleReply(id: string) {
    replyToId.value = replyToId.value === id ? null : id;
}
</script>

<template>
    <div :class="section ? (compact ? 'space-y-4' : 'space-y-6') : undefined">
        <component
            :is="compact ? 'h3' : 'h2'"
            v-if="section && title"
            :class="compact ? 'text-sm font-medium' : 'text-xl font-semibold'"
        >
            {{ title }}
        </component>

        <ul
            v-if="comments.length"
            class="space-y-4"
            :class="depth > 0 ? '' : 'space-y-5'"
        >
            <li
                v-for="comment in comments"
                :key="comment.id"
                class="list-none"
                :class="depth > 0 ? 'space-y-2' : ''"
            >
                <component
                    :is="depth === 0 ? 'article' : 'div'"
                    :class="
                        depth === 0
                            ? 'space-y-2 rounded-xl border-2 border-border/80 bg-card/40 p-4 text-sm shadow-sm'
                            : 'space-y-2 text-sm'
                    "
                >
                    <div class="space-y-1">
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <p class="text-xs text-muted-foreground">
                                {{ comment.author ?? '—' }}
                                <span v-if="comment.created_at" class="ml-2">
                                    {{ formatDateTime(comment.created_at) }}
                                </span>
                            </p>
                            <LikeButton
                                :likes_count="comment.likes_count ?? 0"
                                :liked="comment.liked ?? false"
                                :can-like="mayLike()"
                                :like-form="
                                    mayLike()
                                        ? CommentaryLikeController.toggle.form(
                                              comment.id,
                                          )
                                        : undefined
                                "
                            />
                        </div>
                        <p class="whitespace-pre-wrap">
                            {{ comment.content }}
                        </p>
                        <button
                            v-if="mayReply()"
                            type="button"
                            class="text-xs text-muted-foreground underline"
                            @click="toggleReply(comment.id)"
                        >
                            {{
                                replyToId === comment.id
                                    ? 'Отмена'
                                    : 'Ответить'
                            }}
                        </button>
                    </div>

                    <Form
                        v-if="mayReply() && replyToId === comment.id"
                        v-bind="commentForm"
                        reset-on-success
                        class="flex flex-col gap-2"
                        :class="
                            depth === 0 ? 'border-t border-border pt-3' : ''
                        "
                        v-slot="{ errors, processing }"
                        @success="replyToId = null"
                    >
                        <input
                            type="hidden"
                            name="parent_id"
                            :value="comment.id"
                        />
                        <textarea
                            name="content"
                            required
                            rows="3"
                            maxlength="2000"
                            class="w-full border border-border bg-background p-2 text-sm"
                            placeholder="Ответ"
                        />
                        <InputError :message="errors.content" />
                        <Button
                            type="submit"
                            :disabled="processing"
                            size="sm"
                            class="w-fit"
                        >
                            Отправить
                        </Button>
                    </Form>

                    <div
                        v-if="comment.children.length"
                        class="mt-3 border-l border-border pl-4"
                    >
                        <CommentThread
                            :comments="comment.children"
                            :comment-form="commentForm"
                            :can-reply="mayReply()"
                            :can-like="mayLike()"
                            :depth="depth + 1"
                        />
                    </div>
                </component>
            </li>
        </ul>

        <p
            v-if="section && comments.length === 0"
            class="text-sm text-muted-foreground"
        >
            Пока нет комментариев.
        </p>

        <div
            v-if="section && canInteract"
            :class="compact ? 'space-y-2' : 'border-t border-border pt-6'"
        >
            <Button
                v-if="!showRootForm"
                type="button"
                variant="outline"
                :size="compact ? 'sm' : 'default'"
                @click="showRootForm = true"
            >
                Написать комментарий
            </Button>

            <Form
                v-else
                v-bind="commentForm"
                reset-on-success
                class="flex flex-col gap-2"
                :class="compact ? '' : 'gap-3'"
                :preserve-scroll="preserveScroll"
                v-slot="{ errors, processing }"
                @success="showRootForm = false"
            >
                <label class="text-sm font-medium" :for="fieldId">
                    {{ fieldLabel }}
                </label>
                <textarea
                    :id="fieldId"
                    v-focus
                    name="content"
                    required
                    :rows="compact ? 3 : 4"
                    maxlength="2000"
                    class="w-full border border-border bg-background p-2 text-sm"
                    placeholder="Текст комментария"
                />
                <InputError :message="errors.content" />
                <div class="flex flex-wrap gap-2">
                    <Button
                        type="submit"
                        :disabled="processing"
                        :size="compact ? 'sm' : 'default'"
                        class="w-fit"
                    >
                        Отправить
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        :size="compact ? 'sm' : 'default'"
                        @click="showRootForm = false"
                    >
                        Отмена
                    </Button>
                </div>
            </Form>
        </div>
        <p
            v-else-if="section && showLoginPrompt"
            class="text-sm text-muted-foreground"
            :class="compact ? '' : 'border-t border-border pt-6'"
        >
            <Link :href="login()" class="underline">Войдите</Link>, чтобы
            оставить комментарий.
        </p>
    </div>
</template>