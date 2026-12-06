<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AdminNav from '@/components/admin/AdminNav.vue';
import PageLayout from '@/components/layout/PageLayout.vue';
import { formatDateTime } from '@/lib/format';
import { pagePanelClass } from '@/lib/layout';
import { Button } from '@/components/ui/button';
import { show as adminApplicationShow } from '@/routes/admin/task-applications';
import type { AdminTaskApplicationListItem } from '@/types/admin';

defineProps<{
    taskApplications: AdminTaskApplicationListItem[];
}>();
</script>

<template>
    <Head title="Админ — заявки" />

    <PageLayout
        title="Админ-панель"
        description="Новости, тренажёры, заявки и пользователи."
    >
        <AdminNav active="applications" />

        <div :class="[pagePanelClass, 'space-y-4']">
            <p class="text-sm text-muted-foreground">
                Ожидают решения: {{ taskApplications.length }}
            </p>

            <p
                v-if="taskApplications.length === 0"
                class="border border-border px-4 py-8 text-center text-sm text-muted-foreground"
            >
                Нет заявок на рассмотрении.
            </p>

            <ul
                v-else
                class="divide-y divide-border border border-border text-sm"
            >
                <li
                    v-for="item in taskApplications"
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
                                formatDateTime(item.created_at)
                            }}</span>
                            <span
                                v-if="item.test_generation_status === 'pending'"
                                class="text-primary ml-2"
                            >
                                · генерация автотестов
                            </span>
                            <span
                                v-else-if="
                                    item.test_generation_status === 'failed'
                                "
                                class="text-destructive ml-2"
                            >
                                · ошибка генерации
                            </span>
                        </p>
                    </div>
                    <Button as-child variant="outline" size="sm">
                        <Link :href="adminApplicationShow(item.id)">
                            Открыть
                        </Link>
                    </Button>
                </li>
            </ul>
        </div>
    </PageLayout>
</template>