<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import PageContainer from '@/components/layout/PageContainer.vue';
import PagePanel from '@/components/layout/PagePanel.vue';
import PageTitle from '@/components/layout/PageTitle.vue';
import { Button } from '@/components/ui/button';
import { index as settingsIndex } from '@/routes/settings';
import { index as mySolutionsIndex } from '@/routes/user/solutions';

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head title="Профиль" />

    <PageContainer narrow>
        <PageTitle
            title="Профиль"
            description="Краткая информация об аккаунте."
        />

        <PagePanel v-if="user" class="space-y-6">
            <dl class="grid gap-4 text-base sm:grid-cols-[8rem_1fr]">
                <dt class="text-muted-foreground">Login</dt>
                <dd class="font-medium">{{ user.login }}</dd>
                <dt class="text-muted-foreground">Email</dt>
                <dd>{{ user.email }}</dd>
            </dl>

            <div class="flex flex-wrap gap-3">
                <Button as-child variant="secondary">
                    <Link :href="mySolutionsIndex()">Мои решения</Link>
                </Button>
                <Button as-child variant="outline">
                    <Link :href="settingsIndex()">Настройки аккаунта</Link>
                </Button>
            </div>
        </PagePanel>
    </PageContainer>
</template>