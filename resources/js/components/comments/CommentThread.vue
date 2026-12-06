<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ref } from 'vue';
import CommentaryLikeController from '@/actions/App/Http/Controllers/Commentary/LikeController';
import InputError from '@/components/InputError.vue';
import LikeButton from '@/components/LikeButton.vue';
import { Button } from '@/components/ui/button';
import type { CommentNode } from '@/types/comment';
import type { FormBindingProps } from '@/types/form';

type Props = {
    comments: CommentNode[];
    commentForm: FormBindingProps;
    canReply: boolean;
    canLike?: boolean;
    depth?: number;
};

withDefaults(defineProps<Props>(), {
    depth: 0,
    canLike: false,
});

const replyToId = ref<string | null>(null);

/**
 * Переключает форму ответа на комментарий.
 */
function toggleReply(id: string) {
    replyToId.value = replyToId.value === id ? null : id;
}
</script>

<template>
    <ul
        class="space-y-4"
        :class="depth > 0 ? 'mt-3 border-l border-border pl-4' : 'space-y-5'"
    >
        <li
            v-for="comment in comments"
            :key="comment.id"
            :class="depth === 0 ? 'list-none' : 'space-y-2 text-sm'"
        >
            <article
                v-if="depth === 0"
                class="space-y-2 rounded-xl border-2 border-border/80 bg-card/40 p-4 text-sm shadow-sm"
            >
                <div class="space-y-1">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <p class="text-xs text-muted-foreground">
                            {{ comment.author ?? '—' }}
                            <span v-if="comment.created_at" class="ml-2">
                                {{
                                    new Date(
                                        comment.created_at,
                                    ).toLocaleString()
                                }}
                            </span>
                        </p>
                        <LikeButton
                            :likes_count="comment.likes_count ?? 0"
                            :liked="comment.liked ?? false"
                            :can-like="canLike"
                            :like-form="
                                canLike
                                    ? CommentaryLikeController.toggle.form(
                                          comment.id,
                                      )
                                    : undefined
                            "
                        />
                    </div>
                    <p class="whitespace-pre-wrap">{{ comment.content }}</p>
                    <button
                        v-if="canReply"
                        type="button"
                        class="text-xs text-muted-foreground underline"
                        @click="toggleReply(comment.id)"
                    >
                        {{
                            replyToId === comment.id ? 'Отмена' : 'Ответить'
                        }}
                    </button>
                </div>

                <Form
                    v-if="canReply && replyToId === comment.id"
                    v-bind="commentForm"
                    reset-on-success
                    class="flex flex-col gap-2 border-t border-border pt-3"
                    v-slot="{ errors, processing }"
                    @success="replyToId = null"
                >
                    <input type="hidden" name="parent_id" :value="comment.id" />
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

                <CommentThread
                    v-if="comment.children.length"
                    :comments="comment.children"
                    :comment-form="commentForm"
                    :can-reply="canReply"
                    :can-like="canLike"
                    :depth="depth + 1"
                />
            </article>

            <template v-else>
                <div class="space-y-1">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <p class="text-xs text-muted-foreground">
                            {{ comment.author ?? '—' }}
                            <span v-if="comment.created_at" class="ml-2">
                                {{
                                    new Date(
                                        comment.created_at,
                                    ).toLocaleString()
                                }}
                            </span>
                        </p>
                        <LikeButton
                            :likes_count="comment.likes_count ?? 0"
                            :liked="comment.liked ?? false"
                            :can-like="canLike"
                            :like-form="
                                canLike
                                    ? CommentaryLikeController.toggle.form(
                                          comment.id,
                                      )
                                    : undefined
                            "
                        />
                    </div>
                    <p class="whitespace-pre-wrap">{{ comment.content }}</p>
                    <button
                        v-if="canReply"
                        type="button"
                        class="text-xs text-muted-foreground underline"
                        @click="toggleReply(comment.id)"
                    >
                        {{
                            replyToId === comment.id ? 'Отмена' : 'Ответить'
                        }}
                    </button>
                </div>

                <Form
                    v-if="canReply && replyToId === comment.id"
                    v-bind="commentForm"
                    reset-on-success
                    class="flex flex-col gap-2"
                    v-slot="{ errors, processing }"
                    @success="replyToId = null"
                >
                    <input type="hidden" name="parent_id" :value="comment.id" />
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

                <CommentThread
                    v-if="comment.children.length"
                    :comments="comment.children"
                    :comment-form="commentForm"
                    :can-reply="canReply"
                    :can-like="canLike"
                    :depth="depth + 1"
                />
            </template>
        </li>
    </ul>
</template>