<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PageContainer from '@/components/layout/PageContainer.vue';
import PagePanel from '@/components/layout/PagePanel.vue';
import PageTitle from '@/components/layout/PageTitle.vue';
import { show as trainerShow } from '@/routes/trainers';

type SolutionItem = {
    id: string;
    code: string | null;
    created_at: string | null;
    trainer_id: string;
    trainer_title: string | null;
};

type Props = {
    solutions: SolutionItem[];
};

defineProps<Props>();

const formatDate = (value: string | null) =>
    value ? new Date(value).toLocaleString() : '—';
</script>

<template>
    <Head title="Мои решения" />

    <PageContainer narrow>
        <PageTitle
            title="Мои решения"
            description="Все опубликованные решения тренажёров."
        />

        <PagePanel>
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
                            v-if="item.trainer_title"
                            :href="
                                trainerShow(item.trainer_id, {
                                    query: { tab: 'solutions' },
                                })
                            "
                            class="font-medium text-primary underline"
                        >
                            {{ item.trainer_title }}
                        </Link>
                        <span class="text-xs text-muted-foreground">{{
                            formatDate(item.created_at)
                        }}</span>
                    </div>
                    <pre
                        class="max-h-48 overflow-auto rounded-md border border-border bg-muted/30 p-3 font-mono text-xs whitespace-pre-wrap"
                        >{{ item.code ?? '' }}</pre
                    >
                </li>
            </ul>
        </PagePanel>
    </PageContainer>
</template>