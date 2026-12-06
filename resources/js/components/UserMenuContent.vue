<script setup lang="ts">
import { Form, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { ClipboardList, Code2, ListChecks, LogOut, Settings, User } from '@lucide/vue';
import SessionController from '@/actions/App/Http/Controllers/Auth/SessionController';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import { index as settingsIndex } from '@/routes/settings';
import { index as profilePage } from '@/routes/profile';
import { index as mySolutionsIndex } from '@/routes/user/solutions';
import { index as trainerApplicationsIndex } from '@/routes/trainer-applications';
import { index as moderationApplicationsIndex } from '@/routes/trainer-applications/moderation';
import type { User as AuthUser } from '@/types';

type Props = {
    user: AuthUser;
};

defineProps<Props>();

const page = usePage();
const isAdmin = computed(() => page.props.auth.isAdmin);
const isModerator = computed(() => page.props.auth.isModerator);
</script>

<template>
    <DropdownMenuLabel class="px-2 py-1 text-xs text-muted-foreground">
        {{ user.email }}
    </DropdownMenuLabel>
    <DropdownMenuSeparator />
    <DropdownMenuGroup>
        <DropdownMenuItem :as-child="true">
            <Link class="cursor-pointer" :href="profilePage()">
                <User class="mr-2 h-4 w-4" />
                Профиль
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem :as-child="true">
            <Link class="cursor-pointer" :href="mySolutionsIndex()">
                <Code2 class="mr-2 h-4 w-4" />
                Мои решения
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem v-if="!isAdmin" :as-child="true">
            <Link class="cursor-pointer" :href="trainerApplicationsIndex()">
                <ClipboardList class="mr-2 h-4 w-4" />
                Мои заявки
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem v-if="isModerator" :as-child="true">
            <Link class="cursor-pointer" :href="moderationApplicationsIndex()">
                <ListChecks class="mr-2 h-4 w-4" />
                Модерация заявок
            </Link>
        </DropdownMenuItem>
        <DropdownMenuItem :as-child="true">
            <Link class="cursor-pointer" :href="settingsIndex()">
                <Settings class="mr-2 h-4 w-4" />
                Настройки
            </Link>
        </DropdownMenuItem>
    </DropdownMenuGroup>
    <DropdownMenuSeparator />
    <DropdownMenuItem :as-child="true">
        <Form
            v-bind="SessionController.destroy.form()"
            class="w-full"
            v-slot="{ processing }"
        >
            <button
                type="submit"
                class="flex w-full cursor-pointer items-center px-2 py-1.5 text-sm"
                :disabled="processing"
            >
                <LogOut class="mr-2 h-4 w-4" />
                Выход
            </button>
        </Form>
    </DropdownMenuItem>
</template>