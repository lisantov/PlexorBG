<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PageContainer from '@/components/layout/PageContainer.vue';
import PagePanel from '@/components/layout/PagePanel.vue';
import PageTitle from '@/components/layout/PageTitle.vue';
import { Button } from '@/components/ui/button';
import { edit as settingsEdit } from '@/routes/profile';
import { show as trainerShow } from '@/routes/trainers';

type ProfileSolution = {
    id: string;
    code: string | null;
    created_at: string | null;
    trainer_id: string;
    trainer_title: string | null;
};

type Props = {
    solutions: ProfileSolution[];
};

defineProps<Props>();

const page = usePage();
const user = computed(() => page.props.auth.user);

const formatDate = (value: string | null) =>
    value ? new Date(value).toLocaleString() : '—';
</script>

<template>
    <Head title="Профиль" />

    <PageContainer narrow>
        <PageTitle
            title="Профиль"
            description="Данные вашего аккаунта и опубликованные решения."
        />

        <PagePanel v-if="user" class="mb-8 space-y-6">
            <dl class="grid gap-4 text-base sm:grid-cols-[8rem_1fr]">
                <dt class="text-muted-foreground">Login</dt>
                <dd class="font-medium">{{ user.login }}</dd>
                <dt class="text-muted-foreground">Email</dt>
                <dd>{{ user.email }}</dd>
            </dl>

            <Button as-child variant="secondary">
                <Link :href="settingsEdit()">Настройки аккаунта</Link>
            </Button>
        </PagePanel>

        <PagePanel class="space-y-4">
            <h2 class="text-lg font-semibold">Мои решения</h2>
            <p class="text-sm text-muted-foreground">
                Все решения, которые вы отправили на платформу.
            </p>

            <p
                v-if="solutions.length === 0"
                class="border border-border px-4 py-8 text-center text-sm text-muted-foreground"
            >
                Вы ещё не публиковали решения. Откройте любой тренажёр и
                отправьте код.
            </p>

            <ul
                v-else
                class="divide-y divide-border border border-border text-sm"
            >
                <li
                    v-for="item in solutions"
                    :key="item.id"
                    class="space-y-2 px-4 py-4"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <Link
                            v-if="item.trainer_title"
                            :href="
                                trainerShow(item.trainer_id, {
                                    query: { tab: 'solutions' },
                                })
                            "
                            class="font-medium text-primary underline"
                        >
                            {{ item.trainer_title }}
                        </Link>
                        <span class="text-xs text-muted-foreground">{{
                            formatDate(item.created_at)
                        }}</span>
                    </div>
                    <pre
                        class="max-h-40 overflow-auto rounded-md border border-border bg-muted/30 p-3 font-mono text-xs whitespace-pre-wrap"
                        >{{ item.code ?? '' }}</pre
                    >
                </li>
            </ul>
        </PagePanel>
    </PageContainer>
</template>