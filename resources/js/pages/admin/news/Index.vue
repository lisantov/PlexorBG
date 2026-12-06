<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import { computed } from 'vue';
import AdminNav from '@/components/admin/AdminNav.vue';
import NewsController from '@/actions/App/Http/Controllers/Admin/NewsController';
import ConfirmDeleteDialog from '@/components/shared/ConfirmDeleteDialog.vue';
import PageLayout from '@/components/layout/PageLayout.vue';
import { formatDateTime } from '@/lib/format';
import { pagePanelClass } from '@/lib/layout';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { create as adminNewsCreate, edit as adminNewsEdit, index as adminNewsIndex } from '@/routes/admin/news';
import type {
    AdminNewsListItem,
    AdminNewsSort,
    AdminNewsStatusFilter,
} from '@/types/admin';

const props = defineProps<{
    news_status: AdminNewsStatusFilter;
    news_search: string;
    news_sort: AdminNewsSort;
    news: AdminNewsListItem[];
}>();

const newsStatusOptions: { value: AdminNewsStatusFilter; label: string }[] = [
    { value: 'all', label: 'Все статусы' },
    { value: 'PUBLISHED', label: 'Опубликовано' },
    { value: 'DRAFT', label: 'Черновик' },
    { value: 'HIDDEN', label: 'Скрыто' },
    { value: 'ARCHIVED', label: 'В архиве' },
];

const newsSortOptions: { value: AdminNewsSort; label: string }[] = [
    { value: 'latest', label: 'Сначала новые' },
    { value: 'likes', label: 'По лайкам' },
];

const sortLabel = computed(
    () =>
        newsSortOptions.find((o) => o.value === props.news_sort)?.label ??
        'Сортировка',
);

function newsQuery(
    overrides: Partial<{
        news_status: string;
        news_search: string;
        news_sort: string;
    }> = {},
) {
    const q: Record<string, string | undefined> = {};
    const status = overrides.news_status ?? props.news_status;
    if (status !== 'all') {
        q.news_status = status;
    }
    const search = overrides.news_search ?? props.news_search;
    if (search !== '') {
        q.news_search = search;
    }
    const sort = overrides.news_sort ?? props.news_sort;
    if (sort !== 'latest') {
        q.news_sort = sort;
    }

    return adminNewsIndex({ query: q });
}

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
</script>

<template>
    <Head title="Админ — новости" />

    <PageLayout
        title="Админ-панель"
        description="Новости, тренажёры, заявки и пользователи."
    >
        <AdminNav active="news" />

        <div :class="[pagePanelClass, 'space-y-4']">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-muted-foreground">
                    Всего: {{ news.length }}
                </p>
                <Button as-child>
                    <Link :href="adminNewsCreate()">Добавить новость</Link>
                </Button>
            </div>

            <div class="flex flex-wrap gap-1 text-sm">
                <Link
                    v-for="option in newsStatusOptions"
                    :key="option.value"
                    :href="newsQuery({ news_status: option.value })"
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

            <div class="mb-4 flex flex-wrap items-center gap-3">
                <Form
                    v-bind="adminNewsIndex.form()"
                    class="flex min-w-0 flex-1 flex-wrap items-center gap-3"
                >
                    <input
                        v-if="news_status !== 'all'"
                        type="hidden"
                        name="news_status"
                        :value="news_status"
                    />
                    <input
                        v-if="news_sort !== 'latest'"
                        type="hidden"
                        name="news_sort"
                        :value="news_sort"
                    />
                    <Input
                        type="search"
                        name="news_search"
                        placeholder="Поиск по заголовку"
                        class="h-10 min-w-[12rem] flex-1 md:max-w-xl"
                        :default-value="news_search"
                    />
                    <Button
                        type="submit"
                        variant="secondary"
                        class="h-10 shrink-0 px-5"
                    >
                        Найти
                    </Button>
                    <Link
                        v-if="news_search !== ''"
                        :href="newsQuery({ news_search: '' })"
                        class="shrink-0 text-sm text-muted-foreground underline hover:text-foreground"
                    >
                        Сбросить
                    </Link>
                </Form>

                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="outline"
                            class="h-10 shrink-0 gap-2 border-2"
                        >
                            {{ sortLabel }}
                            <ChevronDown class="size-4 opacity-70" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="min-w-44">
                        <DropdownMenuItem
                            v-for="option in newsSortOptions"
                            :key="option.value"
                            as-child
                        >
                            <Link
                                :href="
                                    newsQuery({ news_sort: option.value })
                                "
                                preserve-scroll
                                class="w-full cursor-pointer"
                                :class="
                                    news_sort === option.value
                                        ? 'font-medium text-primary'
                                        : ''
                                "
                            >
                                {{ option.label }}
                            </Link>
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>

            <p
                v-if="news.length === 0"
                class="border border-border px-4 py-8 text-center text-sm text-muted-foreground"
            >
                Новостей не найдено.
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
                                formatDateTime(item.created_at)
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
                            :description="`«${item.title}» скроется с сайта и перейдёт в архив.`"
                            size="sm"
                        />
                    </div>
                </li>
            </ul>
        </div>
    </PageLayout>
</template>