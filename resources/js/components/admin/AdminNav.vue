<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { index as adminApplicationsIndex } from '@/routes/admin/applications';
import { index as adminNewsIndex } from '@/routes/admin/news';
import { index as adminTasksIndex } from '@/routes/admin/tasks';
import { index as adminUsersIndex } from '@/routes/admin/users';

defineProps<{
    active: 'news' | 'tasks' | 'applications' | 'users';
}>();

const tabClass = (active: boolean) => [
    'border-b-2 px-1 pb-2 text-sm transition-colors',
    active
        ? 'border-primary text-primary font-medium'
        : 'border-transparent text-muted-foreground hover:text-foreground',
];
</script>

<template>
    <nav class="mb-8 flex flex-wrap gap-6 border-b-2 border-border/80">
        <Link :href="adminNewsIndex()" :class="tabClass(active === 'news')">
            Новости
        </Link>
        <Link :href="adminTasksIndex()" :class="tabClass(active === 'tasks')">
            Тренажёры
        </Link>
        <Link
            :href="adminApplicationsIndex()"
            :class="tabClass(active === 'applications')"
        >
            Заявки · тренажёры
        </Link>
        <Link :href="adminUsersIndex()" :class="tabClass(active === 'users')">
            Пользователи
        </Link>
    </nav>
</template>