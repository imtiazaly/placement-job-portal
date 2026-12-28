<script setup lang="ts">
import type { Component } from 'vue';

type Props = {
    title: string;
    description: string;
    icon?: Component;
};

defineProps<Props>();
</script>

<template>
    <div
        role="region"
        :aria-label="title"
        class="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50/70 px-6 py-10 text-center dark:border-slate-700 dark:bg-slate-900/50"
    >
        <div
            v-if="icon"
            class="mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-slate-200/70 text-slate-500 dark:bg-slate-800 dark:text-slate-400"
            aria-hidden="true"
        >
            <component :is="icon" class="h-5 w-5" />
        </div>
        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">
            {{ title }}
        </h3>
        <p class="mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-400">
            {{ description }}
        </p>
        <div v-if="$slots.action" class="mt-4">
            <slot name="action" />
        </div>
    </div>
</template>
