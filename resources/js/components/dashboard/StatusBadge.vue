<script setup lang="ts">
import { computed } from "vue";

type Props = {
    status: string;
};

const props = defineProps<Props>();

const styleMap: Record<string, { label: string; classes: string }> = {
    // Application statuses
    applied: {
        label: "Applied",
        classes:
            "bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-950/60 dark:text-sky-300 dark:ring-sky-500/30",
    },
    shortlisted: {
        label: "Shortlisted",
        classes:
            "bg-indigo-50 text-indigo-700 ring-indigo-600/20 dark:bg-indigo-950/60 dark:text-indigo-300 dark:ring-indigo-500/30",
    },
    interview: {
        label: "Interview",
        classes:
            "bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-500/30",
    },
    offered: {
        label: "Offered",
        classes:
            "bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-500/30",
    },
    rejected: {
        label: "Rejected",
        classes:
            "bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-500/30",
    },
    withdrawn: {
        label: "Withdrawn",
        classes:
            "bg-slate-100 text-slate-600 ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-500/30",
    },
    // Opportunity statuses
    published: {
        label: "Published",
        classes:
            "bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-950/60 dark:text-emerald-300 dark:ring-emerald-500/30",
    },
    draft: {
        label: "Draft",
        classes:
            "bg-slate-100 text-slate-700 ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-500/30",
    },
    paused: {
        label: "Paused",
        classes:
            "bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-500/30",
    },
    closed: {
        label: "Closed",
        classes:
            "bg-rose-50 text-rose-700 ring-rose-600/20 dark:bg-rose-950/60 dark:text-rose-300 dark:ring-rose-500/30",
    },
};

const normalized = computed(() => props.status.toLowerCase());

const badge = computed(() => {
    return (
        styleMap[normalized.value] ?? {
            label: props.status.charAt(0).toUpperCase() + props.status.slice(1),
            classes:
                "bg-slate-100 text-slate-700 ring-slate-500/20 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-500/30",
        }
    );
});
</script>

<template>
    <span
        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset"
        :class="badge.classes"
    >
        {{ badge.label }}
    </span>
</template>
