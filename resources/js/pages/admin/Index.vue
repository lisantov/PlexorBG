<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import NewsController from '@/actions/App/Http/Controllers/Admin/NewsController';
import TrainerController from '@/actions/App/Http/Controllers/Admin/TrainerController';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import PageContainer from '@/components/layout/PageContainer.vue';
import PagePanel from '@/components/layout/PagePanel.vue';
import PageTitle from '@/components/layout/PageTitle.vue';
import { Button } from '@/components/ui/button';
import { index as adminIndex } from '@/routes/admin';
import {
    create as adminNewsCreate,
    edit as adminNewsEdit,
} from '@/routes/admin/news';
import {
    create as adminTrainerCreate,
    edit as adminTrainerEdit,
} from '@/routes/admin/trainers';
import { show as adminApplicationShow } from '@/routes/admin/trainer-applications';
import type {
    AdminNewsListItem,
    AdminNewsStatusFilter,
    AdminTab,
    AdminTrainerApplicationListItem,
    AdminTrainerListItem,
    AdminTrainerStatusFilter,
} from '@/types/admin';

type Props = {
    tab: AdminTab;
    news_status: AdminNewsStatusFilter;
    trainer_status: AdminTrainerStatusFilter;
    news: AdminNewsListItem[];
    trainers: AdminTrainerListItem[];
    trainerApplications: AdminTrainerApplicationListItem[];
};

defineProps<Props>();

const newsStatusOptions: { value: AdminNewsStatusFilter; label: string }[] = [
    { value: 'all', label: 'Все статусы' },
    { value: 'PUBLISHED', label: 'Опубликовано' },
    { value: 'DRAFT', label: 'Черновик' },
    { value: 'HIDDEN', label: 'Скрыто' },
    { value: 'ARCHIVED', label: 'В архиве' },
];

const trainerStatusOptions: {
    value: AdminTrainerStatusFilter;
    label: string;
}[] = [
    { value: 'all', label: 'Все статусы' },
    { value: 'APPROVED', label: 'Опубликован' },
    { value: 'CREATED', label: 'На рассмотрении' },
    { value: 'REJECTED', label: 'Отклонён' },
    { value: 'ARCHIVED', label: 'В архиве' },
];

const newsStatusLabel = (status: AdminNewsListItem['status']) => {
    switch (status) {
        case 'PUBLISHED':
            return 'Опубликовано';
        case 'DRAFT':
            return 'Черновик';
        case 'HIDDEN':
            return 'Скрыто';
        case 'ARCHIVED':
            return 'В архиве';
        default:
            return status;
    }
};

const trainerStatusLabel = (status: AdminTrainerListItem['status']) => {
    switch (status) {
        case 'APPROVED':
            return 'Опубликован';
        case 'CREATED':
            return 'На рассмотрении';
        case 'REJECTED':
            return 'Отклонён';
        case 'ARCHIVED':
            return 'В архиве';
        default:
            return status;
    }
};

const newsStatusHref = (value: AdminNewsStatusFilter) =>
    adminIndex({
        query: {
            tab: 'news',
            news_status: value === 'all' ? undefined : value,
        },
    });

const trainerStatusHref = (value: AdminTrainerStatusFilter) =>
    adminIndex({
        query: {
            tab: 'trainers',
            trainer_status: value === 'all' ? undefined : value,
        },
    });

const tabLinkClass = (active: boolean) => [
    'border-b-2 px-1 pb-2 text-sm transition-colors',
    active
        ? 'border-primary text-primary font-medium'
        : 'border-transparent text-muted-foreground hover:text-foreground',
];

const formatDate = (value: string | null) =>
    value ? new Date(value).toLocaleString() : '—';
</script>

<template>
    <Head title="Админ-панель" />

    <PageContainer>
        <PageTitle
            title="Админ-панель"
            description="Новости, тренажёры и заявки от пользователей."
        />

        <nav class="mb-8 flex gap-8 border-b-2 border-border/80">
            <Link
                :href="adminIndex({ query: { tab: 'news' } })"
                :class="tabLinkClass(tab === 'news')"
            >
                Новости
            </Link>
            <Link
                :href="adminIndex({ query: { tab: 'trainers' } })"
                :class="tabLinkClass(tab === 'trainers')"
            >
                Тренажёры
            </Link>
            <Link
                :href="adminIndex({ query: { tab: 'applications' } })"
                :class="tabLinkClass(tab === 'applications')"
            >
                Заявки · тренажёры
            </Link>
        </nav>

        <PagePanel v-if="tab === 'news'" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-muted-foreground">
                    Всего: {{ news.length }}
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    <div class="flex flex-wrap gap-1 text-sm">
                        <Link
                            v-for="option in newsStatusOptions"
                            :key="option.value"
                            :href="newsStatusHref(option.value)"
                            class="rounded-md border border-border px-3 py-1.5 transition-colors"
                            :class="
                                news_status === option.value
                                    ? 'bg-primary text-primary-foreground'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                        >
                            {{ option.label }}
                        </Link>
                    </div>
                    <Button as-child>
                        <Link :href="adminNewsCreate()">Добавить новость</Link>
                    </Button>
                </div>
            </div>

            <p
                v-if="news.length === 0"
                class="border border-border px-4 py-8 text-center text-sm text-muted-foreground"
            >
                Новостей пока нет.
            </p>

            <ul
                v-else
                class="divide-y divide-border border border-border text-sm"
            >
                <li
                    v-for="item in news"
                    :key="item.id"
                    class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                >
                    <div class="min-w-0 space-y-1">
                        <p class="font-medium">{{ item.title }}</p>
                        <p class="text-xs text-muted-foreground">
                            <span>{{ newsStatusLabel(item.status) }}</span>
                            <span v-if="item.author" class="ml-2">{{
                                item.author
                            }}</span>
                            <span class="ml-2">{{
                                formatDate(item.created_at)
                            }}</span>
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <Button as-child variant="outline" size="sm">
                            <Link :href="adminNewsEdit(item.id)">Изменить</Link>
                        </Button>
                        <ConfirmDeleteDialog
                            :form="NewsController.destroy.form(item.id)"
                            title="Архивировать новость?"
                            :description="`«${item.title}» скроется с сайта и перейдёт в архив. Статус можно изменить при редактировании.`"
                            size="sm"
                        />
                    </div>
                </li>
            </ul>
        </PagePanel>

        <PagePanel v-else-if="tab === 'trainers'" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-muted-foreground">
                    Всего: {{ trainers.length }}
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    <div class="flex flex-wrap gap-1 text-sm">
                        <Link
                            v-for="option in trainerStatusOptions"
                            :key="option.value"
                            :href="trainerStatusHref(option.value)"
                            class="rounded-md border border-border px-3 py-1.5 transition-colors"
                            :class="
                                trainer_status === option.value
                                    ? 'bg-primary text-primary-foreground'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                        >
                            {{ option.label }}
                        </Link>
                    </div>
                    <Button as-child>
                        <Link :href="adminTrainerCreate()">Добавить тренажёр</Link>
                    </Button>
                </div>
            </div>

            <p
                v-if="trainers.length === 0"
                class="border border-border px-4 py-8 text-center text-sm text-muted-foreground"
            >
                Тренажёров пока нет.
            </p>

            <ul
                v-else
                class="divide-y divide-border border border-border text-sm"
            >
                <li
                    v-for="item in trainers"
                    :key="item.id"
                    class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                >
                    <div class="min-w-0 space-y-1">
                        <p class="font-medium">{{ item.title }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ item.description }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            <span>{{ trainerStatusLabel(item.status) }}</span>
                            <span class="ml-2">{{
                                formatDate(item.created_at)
                            }}</span>
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <Button as-child variant="outline" size="sm">
                            <Link :href="adminTrainerEdit(item.id)">
                                Изменить
                            </Link>
                        </Button>
                        <ConfirmDeleteDialog
                            :form="TrainerController.destroy.form(item.id)"
                            title="Архивировать тренажёр?"
                            :description="`«${item.title}» исчезнет из каталога и перейдёт в архив. Статус можно изменить при редактировании.`"
                            size="sm"
                        />
                    </div>
                </li>
            </ul>
        </PagePanel>

        <PagePanel v-else class="space-y-4">
            <p class="text-sm text-muted-foreground">
                Ожидают решения: {{ trainerApplications.length }}
            </p>

            <p
                v-if="trainerApplications.length === 0"
                class="border border-border px-4 py-8 text-center text-sm text-muted-foreground"
            >
                Нет заявок на рассмотрении.
            </p>

            <ul
                v-else
                class="divide-y divide-border border border-border text-sm"
            >
                <li
                    v-for="item in trainerApplications"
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
                        <Link :href="adminApplicationShow(item.id)">
                            Открыть
                        </Link>
                    </Button>
                </li>
            </ul>
        </PagePanel>
    </PageContainer>
</template>
