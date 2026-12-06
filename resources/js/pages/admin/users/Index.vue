<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import { computed } from 'vue';
import AdminNav from '@/components/admin/AdminNav.vue';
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
import { edit as adminUserEdit, index as adminUsersIndex } from '@/routes/admin/users';
import type {
    AdminUserBlockedFilter,
    AdminUserListItem,
    AdminUserRoleFilter,
    AdminUserSort,
} from '@/types/admin';

const props = defineProps<{
    user_search: string;
    user_sort: AdminUserSort;
    user_role: AdminUserRoleFilter;
    user_blocked: AdminUserBlockedFilter;
    users: AdminUserListItem[];
}>();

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

const sortLabel = computed(
    () =>
        userSortOptions.find((o) => o.value === props.user_sort)?.label ??
        'Сортировка',
);

function usersQuery(
    overrides: Partial<{
        user_search: string;
        user_sort: string;
        user_role: string;
        user_blocked: string;
    }> = {},
) {
    const q: Record<string, string | undefined> = {};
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

    return adminUsersIndex({ query: q });
}
</script>

<template>
    <Head title="Админ — пользователи" />

    <PageLayout
        title="Админ-панель"
        description="Новости, тренажёры, заявки и пользователи."
    >
        <AdminNav active="users" />

        <div :class="[pagePanelClass, 'space-y-4']">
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
                    v-bind="adminUsersIndex.form()"
                    class="flex min-w-0 flex-1 flex-wrap items-center gap-3"
                >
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
                            {{ sortLabel }}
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
                                :href="
                                    usersQuery({ user_sort: option.value })
                                "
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
                                formatDateTime(item.created_at)
                            }}</span>
                        </p>
                    </div>
                    <Button as-child variant="outline" size="sm">
                        <Link :href="adminUserEdit(item.id)">Изменить</Link>
                    </Button>
                </li>
            </ul>
        </div>
    </PageLayout>
</template>
