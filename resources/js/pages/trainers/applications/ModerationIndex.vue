<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PageContainer from '@/components/layout/PageContainer.vue';
import PagePanel from '@/components/layout/PagePanel.vue';
import PageTitle from '@/components/layout/PageTitle.vue';
import { Button } from '@/components/ui/button';
import { show as moderationShow } from '@/routes/trainer-applications/moderation';
import type { AdminTrainerApplicationListItem } from '@/types/trainer-application';

type Props = {
    applications: AdminTrainerApplicationListItem[];
};

defineProps<Props>();

const formatDate = (value: string | null) =>
    value ? new Date(value).toLocaleString() : '—';
</script>

<template>
    <Head title="Модерация заявок" />

    <PageContainer>
        <PageTitle
            title="Заявки на тренажёры"
            description="Ожидают решения. Собственные заявки здесь не показываются."
        />

        <PagePanel class="space-y-4">
            <p class="text-sm text-muted-foreground">
                Ожидают решения: {{ applications.length }}
            </p>

            <p
                v-if="applications.length === 0"
                class="border border-border px-4 py-8 text-center text-sm text-muted-foreground"
            >
                Нет заявок на рассмотрении.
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
                        <p class="text-xs text-muted-foreground">
                            <span v-if="item.author">{{ item.author }}</span>
                            <span class="ml-2">{{
                                formatDate(item.created_at)
                            }}</span>
                        </p>
                    </div>
                    <Button as-child variant="outline" size="sm">
                        <Link :href="moderationShow(item.id)">Открыть</Link>
                    </Button>
                </li>
            </ul>
        </PagePanel>
    </PageContainer>
</template>