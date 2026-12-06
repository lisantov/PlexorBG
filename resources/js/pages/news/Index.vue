<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import CatalogCard from '@/components/shared/CatalogCard.vue';
import ListFilters from '@/components/shared/ListFilters.vue';
import PageLayout from '@/components/layout/PageLayout.vue';
import { Button } from '@/components/ui/button';
import { create } from '@/routes/admin/news';
import { index as newsIndex } from '@/routes/news';
import type { NewsListItem, NewsSort } from '@/types/news';

type Props = {
    items: NewsListItem[];
    sort: NewsSort;
    search: string;
};

const props = defineProps<Props>();

const listQuery = (sort: NewsSort) => ({
    sort,
    ...(props.search !== '' ? { search: props.search } : {}),
});

const sortOptions = [
    { value: 'latest', label: 'Сначала новые' },
    { value: 'likes', label: 'По лайкам' },
] as const;

const page = usePage();
const isAdmin = computed(() => page.props.auth.isAdmin);
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head title="Новости" />

    <PageLayout
        title="Новости"
        description="Лента публикаций и анонсов с арены PlexorBG."
    >
        <template v-if="isAdmin" #actions>
            <Button as-child variant="secondary">
                <Link :href="create()">Добавить</Link>
            </Button>
        </template>

        <ListFilters
            :form="newsIndex.form()"
            :search="search"
            :sort="sort"
            :sort-options="[...sortOptions]"
            :sort-href="
                (value) => newsIndex({ query: listQuery(value as NewsSort) })
            "
            :reset-href="newsIndex({ query: { sort } })"
        />

        <p v-if="items.length === 0" class="text-base text-muted-foreground">
            <template v-if="search !== ''">
                Ничего не найдено по запросу «{{ search }}».
            </template>
            <template v-else>Пока нет новостей.</template>
        </p>

        <div v-else class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            <CatalogCard
                v-for="item in items"
                :key="item.id"
                kind="news"
                :news="item"
                :can-like="!!user"
                :show-admin-link="isAdmin"
            />
        </div>
    </PageLayout>
</template>