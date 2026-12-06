<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import InputError from '@/components/forms/InputError.vue';
import PageLayout from '@/components/layout/PageLayout.vue';
import { pagePanelClass } from '@/lib/layout';
import { formatDateTime } from '@/lib/format';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as adminUsersIndex } from '@/routes/admin/users';

type RoleOption = {
    id: string;
    name: string;
};

type UserEdit = {
    id: string;
    login: string;
    email: string;
    role_id: string;
    role_name: string | null;
    is_blocked: boolean;
    created_at: string | null;
};

type Props = {
    user: UserEdit;
    roles: RoleOption[];
};

defineProps<Props>();
</script>

<template>
    <Head title="Редактировать пользователя" />

    <PageLayout
        narrow
        title="Пользователь"
        :description="`Зарегистрирован: ${formatDateTime(user.created_at)}`"
    >
        <div :class="[pagePanelClass, 'flex flex-col gap-4']">
        <Form
            v-bind="UserController.update.form(user.id)"
            class="mb-8 flex flex-col gap-4"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="login">Логин</Label>
                <Input
                    id="login"
                    name="login"
                    required
                    maxlength="255"
                    :default-value="user.login"
                />
                <InputError :message="errors.login" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Email</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    required
                    :default-value="user.email"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="role_id">Роль</Label>
                <select
                    id="role_id"
                    name="role_id"
                    required
                    class="h-10 w-full border border-border bg-background px-3 text-sm"
                >
                    <option
                        v-for="role in roles"
                        :key="role.id"
                        :value="role.id"
                        :selected="role.id === user.role_id"
                    >
                        {{ role.name }}
                    </option>
                </select>
                <InputError :message="errors.role_id" />
            </div>

            <div class="flex items-center gap-2 text-sm">
                <input type="hidden" name="is_blocked" value="0" />
                <input
                    id="is_blocked"
                    type="checkbox"
                    name="is_blocked"
                    value="1"
                    class="rounded border-border"
                    :checked="user.is_blocked"
                />
                <Label for="is_blocked">Учётная запись заблокирована</Label>
            </div>
            <InputError :message="errors.is_blocked" />

            <div class="flex gap-4">
                <Button type="submit" :disabled="processing">Сохранить</Button>
                <Link
                    :href="adminUsersIndex()"
                    class="py-2 text-sm underline"
                >
                    Отмена
                </Link>
            </div>
        </Form>
        </div>
    </PageLayout>
</template>