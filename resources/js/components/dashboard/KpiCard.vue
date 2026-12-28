<script setup lang="ts">
import type { Component } from "vue";

type Tone = "default" | "indigo" | "emerald" | "amber" | "sky";

type Props = {
    label: string;
    value: number | string;
    hint?: string;
    icon?: Component;
    tone?: Tone;
    loading?: boolean;
};

withDefaults(defineProps<Props>(), {
    tone: "default",
    loading: false,
});

const iconClasses: Record<Tone, string> = {
    default:
        "bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300",
    indigo: "bg-indigo-50 text-indigo-700 dark:bg-indigo-950/70 dark:text-indigo-300",
    emerald:
        "bg-emerald-50 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300",
    amber: "bg-amber-50 text-amber-700 dark:bg-amber-950/70 dark:text-amber-300",
    sky: "bg-sky-50 text-sky-700 dark:bg-sky-950/70 dark:text-sky-300",
};
</script>

<template>
    <article
        class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-slate-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700"
    >
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p
                    class="truncate text-xs font-medium tracking-wide text-slate-500 uppercase dark:text-slate-400"
                >
                    {{ label }}
                </p>
                <div
                    v-if="loading"
                    class="mt-2 h-8 w-20 animate-pulse rounded-md bg-slate-200 dark:bg-slate-800"
                    aria-label="Loading metric"
                />
                <p
                    v-else
                    class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums sm:text-3xl dark:text-slate-100"
                >
                    {{ value }}
                </p>
                <p
                    v-if="hint"
                    class="mt-1.5 text-xs text-slate-500 dark:text-slate-400"
                >
                    {{ hint }}
                </p>
            </div>
            <div
                v-if="icon"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"
                :class="iconClasses[tone]"
                aria-hidden="true"
            >
                <component :is="icon" class="h-5 w-5" />
            </div>
        </div>
    </article>
</template>
