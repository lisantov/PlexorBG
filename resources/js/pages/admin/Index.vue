<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import NewsController from '@/actions/App/Http/Controllers/Admin/NewsController';
import TrainerController from '@/actions/App/Http/Controllers/Admin/TrainerController';
import ConfirmDeleteDialog from '@/components/ConfirmDeleteDialog.vue';
import PageContainer from '@/components/layout/PageContainer.vue';
import PagePanel from '@/components/layout/PagePanel.vue';
import PageTitle from '@/components/layout/PageTitle.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { index as adminIndex } from '@/routes/admin';
import {
    create as adminNewsCreate,
    edit as adminNewsEdit,
} from '@/routes/admin/news';
import {
    create as adminTrainerCreate,
    edit as adminTrainerEdit,
} from '@/routes/admin/trainers';
import { edit as adminUserEdit } from '@/routes/admin/users';
import { show as adminApplicationShow } from '@/routes/admin/trainer-applications';
import type {
    AdminNewsListItem,
    AdminNewsSort,
    AdminNewsStatusFilter,
    AdminTab,
    AdminTrainerApplicationListItem,
    AdminTrainerListItem,
    AdminTrainerStatusFilter,
    AdminUserBlockedFilter,
    AdminUserListItem,
    AdminUserRoleFilter,
    AdminUserSort,
} from '@/types/admin';

type Props = {
    tab: AdminTab;
    news_status: AdminNewsStatusFilter;
    news_search: string;
    news_sort: AdminNewsSort;
    news: AdminNewsListItem[];
    trainer_status: AdminTrainerStatusFilter;
    trainers: AdminTrainerListItem[];
    trainerApplications: AdminTrainerApplicationListItem[];
    user_search: string;
    user_sort: AdminUserSort;
    user_role: AdminUserRoleFilter;
    user_blocked: AdminUserBlockedFilter;
    users: AdminUserListItem[];
};

const props = defineProps<Props>();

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

const newsSortOptions: { value: AdminNewsSort; label: string }[] = [
    { value: 'latest', label: 'Сначала новые' },
    { value: 'likes', label: 'По лайкам' },
];

const userSortOptions: { value: AdminUserSort; label: string }[] = [
    { value: 'latest', label: 'Сначала новые' },
    { value: 'login', label: 'По логину' },
];

const userRoleOptions: { value: AdminUserRoleFilter; label: string }[] = [
    { value: 'all', label: 'Все роли' },
    { value: 'User', label: 'User' },
    { value: 'Moderator', label: 'Moderator' },
    { value: 'Admin', label: 'Admin' },
];

const userBlockedOptions: {
    value: AdminUserBlockedFilter;
    label: string;
}[] = [
    { value: 'all', label: 'Все' },
    { value: 'active', label: 'Активные' },
    { value: 'blocked', label: 'Заблокированные' },
];

const adminListForm = (query: Record<string, string | undefined>) => ({
    action: adminIndex({ query }).url,
    method: 'get' as const,
});

function newsQuery(
    overrides: Partial<{
        news_status: string;
        news_search: string;
        news_sort: string;
    }> = {},
) {
    const q: Record<string, string | undefined> = { tab: 'news' };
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

    return adminIndex({ query: q });
}

function usersQuery(
    overrides: Partial<{
        user_search: string;
        user_sort: string;
        user_role: string;
        user_blocked: string;
    }> = {},
) {
    const q: Record<string, string | undefined> = { tab: 'users' };
    const search = overrides.user_search ?? props.user_search;
    if (search !== '') {
        q.user_search = search;
    }
    const sort = overrides.user_sort ?? props.user_sort;
    if (sort !== 'latest') {
        q.user_sort = sort;
    }
    const role = overrides.user_role ?? props.user_role;
    if (role !== 'all') {
        q.user_role = role;
    }
    const blocked = overrides.user_blocked ?? props.user_blocked;
    if (blocked !== 'all') {
        q.user_blocked = blocked;
    }

    return adminIndex({ query: q });
}

const newsStatusHref = (value: AdminNewsStatusFilter) =>
    newsQuery({ news_status: value });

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
</script>

<template>
    <Head title="Админ-панель" />

    <PageContainer>
        <PageTitle
            title="Админ-панель"
            description="Новости, тренажёры, заявки и пользователи."
        />

        <nav class="mb-8 flex flex-wrap gap-6 border-b-2 border-border/80">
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
            <Link
                :href="adminIndex({ query: { tab: 'users' } })"
                :class="tabLinkClass(tab === 'users')"
            >
                Пользователи
            </Link>
        </nav>

        <PagePanel v-if="tab === 'news'" class="space-y-4">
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

            <div class="mb-4 flex flex-wrap items-center gap-3">
                <Form
                    v-bind="
                        adminListForm({
                            tab: 'news',
                            news_status:
                                news_status === 'all' ? undefined : news_status,
                            news_sort:
                                news_sort === 'latest' ? undefined : news_sort,
                        })
                    "
                    class="flex min-w-0 flex-1 flex-wrap items-center gap-3"
                >
                    <input
                        type="hidden"
                        name="tab"
                        value="news"
                    />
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
                        :href="
                            newsQuery({
                                news_search: '',
                            })
                        "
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
                            {{
                                newsSortOptions.find(
                                    (o) => o.value === news_sort,
                                )?.label ?? 'Сортировка'
                            }}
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
                            :description="`«${item.title}» скроется с сайта и перейдёт в архив.`"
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
                        <Link :href="adminTrainerCreate()">
                            Добавить тренажёр
                        </Link>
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
                            :description="`«${item.title}» исчезнет из каталога.`"
                            size="sm"
                        />
                    </div>
                </li>
            </ul>
        </PagePanel>

        <PagePanel v-else-if="tab === 'users'" class="space-y-4">
            <p class="text-sm text-muted-foreground">Всего: {{ users.length }}</p>

            <div class="flex flex-wrap gap-1 text-sm">
                <Link
                    v-for="option in userRoleOptions"
                    :key="option.value"
                    :href="usersQuery({ user_role: option.value })"
                    class="rounded-md border border-border px-3 py-1.5 transition-colors"
                    :class="
                        user_role === option.value
                            ? 'bg-primary text-primary-foreground'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                >
                    {{ option.label }}
                </Link>
            </div>

            <div class="flex flex-wrap gap-1 text-sm">
                <Link
                    v-for="option in userBlockedOptions"
                    :key="option.value"
                    :href="usersQuery({ user_blocked: option.value })"
                    class="rounded-md border border-border px-3 py-1.5 transition-colors"
                    :class="
                        user_blocked === option.value
                            ? 'bg-primary text-primary-foreground'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                >
                    {{ option.label }}
                </Link>
            </div>

            <div class="mb-4 flex flex-wrap items-center gap-3">
                <Form
                    v-bind="
                        adminListForm({
                            tab: 'users',
                            user_sort:
                                user_sort === 'latest' ? undefined : user_sort,
                            user_role: user_role === 'all' ? undefined : user_role,
                            user_blocked:
                                user_blocked === 'all' ? undefined : user_blocked,
                        })
                    "
                    class="flex min-w-0 flex-1 flex-wrap items-center gap-3"
                >
                    <input type="hidden" name="tab" value="users" />
                    <input
                        v-if="user_sort !== 'latest'"
                        type="hidden"
                        name="user_sort"
                        :value="user_sort"
                    />
                    <input
                        v-if="user_role !== 'all'"
                        type="hidden"
                        name="user_role"
                        :value="user_role"
                    />
                    <input
                        v-if="user_blocked !== 'all'"
                        type="hidden"
                        name="user_blocked"
                        :value="user_blocked"
                    />
                    <Input
                        type="search"
                        name="user_search"
                        placeholder="Поиск по логину или email"
                        class="h-10 min-w-[12rem] flex-1 md:max-w-xl"
                        :default-value="user_search"
                    />
                    <Button
                        type="submit"
                        variant="secondary"
                        class="h-10 shrink-0 px-5"
                    >
                        Найти
                    </Button>
                    <Link
                        v-if="user_search !== ''"
                        :href="usersQuery({ user_search: '' })"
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
                            {{
                                userSortOptions.find(
                                    (o) => o.value === user_sort,
                                )?.label ?? 'Сортировка'
                            }}
                            <ChevronDown class="size-4 opacity-70" />
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end" class="min-w-44">
                        <DropdownMenuItem
                            v-for="option in userSortOptions"
                            :key="option.value"
                            as-child
                        >
                            <Link
                                :href="usersQuery({ user_sort: option.value })"
                                preserve-scroll
                                class="w-full cursor-pointer"
                                :class="
                                    user_sort === option.value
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
                v-if="users.length === 0"
                class="border border-border px-4 py-8 text-center text-sm text-muted-foreground"
            >
                Пользователей не найдено.
            </p>

            <ul
                v-else
                class="divide-y divide-border border border-border text-sm"
            >
                <li
                    v-for="item in users"
                    :key="item.id"
                    class="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
                >
                    <div class="min-w-0 space-y-1">
                        <p class="font-medium">{{ item.login }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ item.email }}
                            <span class="ml-2">{{ item.role ?? '—' }}</span>
                            <span
                                v-if="item.is_blocked"
                                class="ml-2 font-medium text-destructive"
                            >
                                заблокирован
                            </span>
                            <span class="ml-2">{{
                                formatDate(item.created_at)
                            }}</span>
                        </p>
                    </div>
                    <Button as-child variant="outline" size="sm">
                        <Link :href="adminUserEdit(item.id)">Изменить</Link>
                    </Button>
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