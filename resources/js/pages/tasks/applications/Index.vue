<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PageLayout from '@/components/layout/PageLayout.vue';
import { pagePanelClass } from '@/lib/layout';
import TaskApplicationList from '@/components/shared/TaskApplicationList.vue';
import { Button } from '@/components/ui/button';
import { create as applicationCreate } from '@/routes/task-applications';
import type { TaskApplicationListItem } from '@/types/task-application';

type Props = {
    applications: TaskApplicationListItem[];
};

defineProps<Props>();
</script>

<template>
    <Head title="Мои заявки" />

    <PageLayout
        title="Мои заявки"
        description="Заявки на добавление тренажёров на арену PlexorBG."
    >
        <template #actions>
            <Button as-child>
                <Link :href="applicationCreate()">Новая заявка</Link>
            </Button>
        </template>

        <div :class="pagePanelClass">
            <TaskApplicationList
                mode="mine"
                :applications="applications"
                empty-message="Вы ещё не отправляли заявок."
                :create-href="applicationCreate()"
            />
        </div>
    </PageLayout>
</template>