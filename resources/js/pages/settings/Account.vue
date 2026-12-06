<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import InputError from '@/components/forms/InputError.vue';
import PasswordInput from '@/components/forms/PasswordInput.vue';
import PageLayout from '@/components/layout/PageLayout.vue';
import { pagePanelClass } from '@/lib/layout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as mySolutionsIndex } from '@/routes/user/solutions';

type Props = {
    passwordRules: string;
};

const props = defineProps<Props>();

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head title="Профиль" />

    <PageLayout
        narrow
        title="Профиль"
        description="Аккаунт, пароль и быстрые ссылки."
    >
        <div
            v-if="user"
            :class="[pagePanelClass, 'mb-10 flex flex-wrap items-center justify-between gap-4']"
        >
            <dl class="grid gap-2 text-sm sm:grid-cols-[5rem_1fr]">
                <dt class="text-muted-foreground">Логин</dt>
                <dd class="font-medium">{{ user.login }}</dd>
                <dt class="text-muted-foreground">Email</dt>
                <dd>{{ user.email }}</dd>
            </dl>
            <Button as-child variant="secondary">
                <Link :href="mySolutionsIndex()">Мои решения</Link>
            </Button>
        </div>

        <section class="mb-10 space-y-6">
            <header>
                <h2 class="mb-0.5 text-base font-medium">Данные профиля</h2>
                <p class="text-sm text-muted-foreground">
                    Изменить логин и почту.
                </p>
            </header>
            <Form
                v-if="user"
                v-bind="ProfileController.update.form()"
                class="space-y-6"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="login">Логин</Label>
                    <Input
                        id="login"
                        name="login"
                        :default-value="user.login"
                        required
                        autocomplete="username"
                    />
                    <InputError :message="errors.login" />
                </div>
                <div class="grid gap-2">
                    <Label for="email">Email</Label>
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        :default-value="user.email"
                        required
                        autocomplete="email"
                    />
                    <InputError :message="errors.email" />
                </div>
                <Button :disabled="processing" data-test="update-profile-button">
                    Сохранить
                </Button>
            </Form>
        </section>

        <section class="space-y-6 border-t border-border pt-10">
            <header>
                <h2 class="mb-0.5 text-base font-medium">Пароль</h2>
                <p class="text-sm text-muted-foreground">
                    6–8 символов, обязательны буквы и цифры.
                </p>
            </header>
            <Form
                v-bind="SecurityController.update.form()"
                reset-on-success
                :reset-on-error="[
                    'password',
                    'password_confirmation',
                    'current_password',
                ]"
                class="space-y-6"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="current_password">Текущий пароль</Label>
                    <PasswordInput
                        id="current_password"
                        name="current_password"
                        autocomplete="current-password"
                    />
                    <InputError :message="errors.current_password" />
                </div>
                <div class="grid gap-2">
                    <Label for="password">Новый пароль</Label>
                    <PasswordInput
                        id="password"
                        name="password"
                        autocomplete="new-password"
                        :passwordrules="props.passwordRules"
                    />
                    <InputError :message="errors.password" />
                </div>
                <div class="grid gap-2">
                    <Label for="password_confirmation">Подтверждение</Label>
                    <PasswordInput
                        id="password_confirmation"
                        name="password_confirmation"
                        autocomplete="new-password"
                        :passwordrules="props.passwordRules"
                    />
                    <InputError :message="errors.password_confirmation" />
                </div>
                <Button
                    :disabled="processing"
                    data-test="update-password-button"
                >
                    Сменить пароль
                </Button>
            </Form>
        </section>
    </PageLayout>
</template>