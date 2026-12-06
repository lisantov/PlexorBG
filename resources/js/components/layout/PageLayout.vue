<script setup lang="ts">
withDefaults(
    defineProps<{
        title?: string;
        description?: string;
        narrow?: boolean;
    }>(),
    { narrow: false },
);
</script>

<template>
    <div
        class="mx-auto w-full px-6 py-10 lg:px-10 lg:py-12"
        :class="narrow ? 'max-w-4xl' : 'max-w-[90rem]'"
    >
        <header
            v-if="title"
            class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
        >
            <div>
                <h1 class="text-3xl font-bold tracking-tight lg:text-4xl">
                    {{ title }}
                </h1>
                <p
                    v-if="description"
                    class="mt-2 max-w-2xl text-base leading-relaxed text-muted-foreground"
                >
                    {{ description }}
                </p>
            </div>
            <div v-if="$slots.actions" class="flex shrink-0 flex-wrap gap-2">
                <slot name="actions" />
            </div>
        </header>
        <slot />
    </div>
</template>