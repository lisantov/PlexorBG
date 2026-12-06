<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { formatDateTime } from '@/lib/format';
import { Button } from '@/components/ui/button';
import {
    taskApplicationStatusLabel,
    type AdminTaskApplicationListItem,
    type TaskApplicationListItem,
} from '@/types/task-application';
import type { LinkComponentBaseProps } from '@inertiajs/core';

type Props = {
    mode: 'mine' | 'moderation';
    applications: TaskApplicationListItem[] | AdminTaskApplicationListItem[];
    emptyMessage: string;
    countLabel?: string;
    showHref?: (id: string) => LinkComponentBaseProps['href'];
    createHref?: LinkComponentBaseProps['href'];
};

defineProps<Props>();

const statusClass = (status: TaskApplicationListItem['status']) => {
    switch (status) {
        case 'CREATED':
            return 'text-primary';
        case 'APPROVED':
            return 'text-green-600 dark:text-green-400';
        case 'REJECTED':
            return 'text-muted-foreground';
        default:
            return '';
    }
};
</script>

<template>
    <p v-if="countLabel" class="text-sm text-muted-foreground">
        {{ countLabel }}
    </p>

    <p
        v-if="applications.length === 0"
        class="border border-border px-4 py-8 text-center text-sm text-muted-foreground"
    >
        {{ emptyMessage }}
        <Link
            v-if="mode === 'mine' && createHref"
            :href="createHref"
            class="ml-1 text-primary underline"
        >
            Создать первую
        </Link>
    </p>

    <ul
        v-else
        class="divide-y divide-border border border-border text-sm"
    >
        <li
            v-for="item in applications"
            :key="item.id"
            class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
        >
            <div class="min-w-0 space-y-1">
                <p class="font-medium">{{ item.title }}</p>
                <p class="text-xs text-muted-foreground">
                    {{ item.description }}
                </p>
                <p
                    v-if="mode === 'mine' && 'status' in item"
                    class="text-xs"
                    :class="statusClass(item.status)"
                >
                    {{ taskApplicationStatusLabel[item.status] }}
                    · {{ formatDateTime(item.created_at) }}
                </p>
                <p v-else class="text-xs text-muted-foreground">
                    <span v-if="'author' in item && item.author">{{
                        item.author
                    }}</span>
                    <span class="ml-2">{{ formatDateTime(item.created_at) }}</span>
                    <span
                        v-if="
                            'test_generation_status' in item &&
                            item.test_generation_status === 'pending'
                        "
                        class="text-primary ml-2"
                    >
                        · генерация автотестов
                    </span>
                    <span
                        v-else-if="
                            'test_generation_status' in item &&
                            item.test_generation_status === 'failed'
                        "
                        class="text-destructive ml-2"
                    >
                        · ошибка генерации
                    </span>
                </p>
            </div>
            <Button
                v-if="mode === 'moderation' && showHref"
                as-child
                variant="outline"
                size="sm"
            >
                <Link :href="showHref(item.id)">Открыть</Link>
            </Button>
        </li>
    </ul>
</template>