<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import PageLayout from '@/components/layout/PageLayout.vue';
import { pagePanelClass } from '@/lib/layout';
import TaskApplicationList from '@/components/shared/TaskApplicationList.vue';
import { show as moderationShow } from '@/routes/task-applications/moderation';
import type { AdminTaskApplicationListItem } from '@/types/task-application';

type Props = {
    applications: AdminTaskApplicationListItem[];
};

const props = defineProps<Props>();
</script>

<template>
    <Head title="Модерация заявок" />

    <PageLayout
        title="Заявки на тренажёры"
        description="Ожидают решения. Собственные заявки здесь не показываются."
    >
        <div :class="pagePanelClass">
            <TaskApplicationList
                mode="moderation"
                :applications="applications"
                :count-label="`Ожидают решения: ${applications.length}`"
                empty-message="Нет заявок на рассмотрении."
                :show-href="(id) => moderationShow(id)"
            />
        </div>
    </PageLayout>
</template>