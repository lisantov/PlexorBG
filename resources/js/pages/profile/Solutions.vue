<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PageLayout from '@/components/layout/PageLayout.vue';
import { pagePanelClass } from '@/lib/layout';
import { formatDateTime } from '@/lib/format';
import { show as taskShow } from '@/routes/tasks';

type SolutionItem = {
    id: string;
    code: string | null;
    created_at: string | null;
    task_id: string;
    task_title: string | null;
};

type Props = {
    solutions: SolutionItem[];
};

defineProps<Props>();

</script>

<template>
    <Head title="Мои решения" />

    <PageLayout
        narrow
        title="Мои решения"
        description="Все опубликованные решения тренажёров."
    >
        <div :class="pagePanelClass">
            <p
                v-if="solutions.length === 0"
                class="border border-border px-4 py-8 text-center text-sm text-muted-foreground"
            >
                Вы ещё не отправляли решения.
            </p>

            <ul
                v-else
                class="divide-y divide-border border border-border text-sm"
            >
                <li
                    v-for="item in solutions"
                    :key="item.id"
                    class="space-y-2 px-4 py-4"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <Link
                            v-if="item.task_title"
                            :href="
                                taskShow(item.task_id, {
                                    query: { tab: 'solutions' },
                                })
                            "
                            class="font-medium text-primary underline"
                        >
                            {{ item.task_title }}
                        </Link>
                        <span class="text-xs text-muted-foreground">{{
                            formatDateTime(item.created_at)
                        }}</span>
                    </div>
                    <pre
                        class="max-h-48 overflow-auto rounded-md border border-border bg-muted/30 p-3 font-mono text-xs whitespace-pre-wrap"
                        >{{ item.code ?? '' }}</pre
                    >
                </li>
            </ul>
        </div>
    </PageLayout>
</template>