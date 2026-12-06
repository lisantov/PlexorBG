<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import PageContainer from '@/components/layout/PageContainer.vue';
import PageTitle from '@/components/layout/PageTitle.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Props = {
    passwordRules: string;
};

const props = defineProps<Props>();

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head title="Настройки аккаунта" />

    <PageContainer narrow>
        <PageTitle
            title="Настройки аккаунта"
            description="Профиль и пароль на одной странице."
        />

        <section class="mb-10 space-y-6">
            <Heading
                variant="small"
                title="Профиль"
                description="Логин и электронная почта."
            />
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
                    Сохранить профиль
                </Button>
            </Form>
        </section>

        <section class="mb-10 space-y-6 border-t border-border pt-10">
            <Heading
                variant="small"
                title="Пароль"
                description="6–8 символов, обязательны буквы и цифры."
            />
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
    </PageContainer>
</template>