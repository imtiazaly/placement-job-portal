<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { BadgeCheck, Briefcase, CalendarClock, MapPin } from "@lucide/vue";
import { computed } from "vue";
import type { OpportunityListItem } from "@/types/opportunity";

type Props = {
    opportunity: OpportunityListItem;
};

const props = defineProps<Props>();

const formatLabel = (value: string): string =>
    value.replace(/_/g, " ").replace(/\b\w/g, (char) => char.toUpperCase());

const salaryRange = computed<string>(() => {
    const { salary_min: min, salary_max: max } = props.opportunity;
    if (min && max) {
        return `PKR ${min.toLocaleString()} - ${max.toLocaleString()}`;
    }
    if (max) {
        return `Up to PKR ${max.toLocaleString()}`;
    }
    if (min) {
        return `From PKR ${min.toLocaleString()}`;
    }
    return "Competitive salary";
});

const deadlineLabel = computed<string | null>(() => {
    if (!props.opportunity.deadline_at) {
        return null;
    }
    const deadline = new Date(`${props.opportunity.deadline_at}T23:59:59`);
    const diffDays = Math.ceil(
        (deadline.getTime() - Date.now()) / (1000 * 60 * 60 * 24),
    );
    if (diffDays < 0) {
        return "Expired";
    }
    if (diffDays === 0) {
        return "Closes today";
    }
    if (diffDays === 1) {
        return "1 day left";
    }
    return `${diffDays} days left`;
});

const visibleSkills = computed(() => props.opportunity.skills.slice(0, 4));
const remainingSkillsCount = computed(() =>
    Math.max(props.opportunity.skills.length - 4, 0),
);
</script>

<template>
    <article
        class="group flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-indigo-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-700"
    >
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div
                    class="flex items-center gap-1.5 text-xs font-medium text-slate-600 dark:text-slate-400"
                >
                    <span class="truncate">{{ opportunity.company.name }}</span>
                    <BadgeCheck
                        v-if="opportunity.company.is_verified"
                        class="h-3.5 w-3.5 shrink-0 text-sky-500"
                        aria-label="Verified company"
                    />
                </div>
                <h2
                    class="mt-1 text-base font-semibold leading-snug text-slate-900 transition group-hover:text-indigo-600 dark:text-slate-100 dark:group-hover:text-indigo-400"
                >
                    <Link
                        :href="`/opportunities/${opportunity.id}`"
                        class="focus:outline-none focus-visible:underline"
                    >
                        {{ opportunity.title }}
                    </Link>
                </h2>
            </div>

            <span
                class="shrink-0 rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700 ring-1 ring-inset ring-indigo-600/20 dark:bg-indigo-950/60 dark:text-indigo-300 dark:ring-indigo-500/30"
            >
                {{ formatLabel(opportunity.work_mode) }}
            </span>
        </div>

        <div
            class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-500 dark:text-slate-400"
        >
            <span class="inline-flex items-center gap-1">
                <Briefcase class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                {{ formatLabel(opportunity.type) }}
            </span>
            <span
                v-if="opportunity.location"
                class="inline-flex items-center gap-1"
            >
                <MapPin class="h-3.5 w-3.5 shrink-0" aria-hidden="true" />
                {{ opportunity.location }}
            </span>
            <span v-if="deadlineLabel" class="inline-flex items-center gap-1">
                <CalendarClock
                    class="h-3.5 w-3.5 shrink-0"
                    aria-hidden="true"
                />
                {{ deadlineLabel }}
            </span>
        </div>

        <p class="mt-3 text-sm font-medium text-slate-800 dark:text-slate-200">
            {{ salaryRange }}
        </p>

        <div v-if="visibleSkills.length" class="mt-3 flex flex-wrap gap-1.5">
            <span
                v-for="skill in visibleSkills"
                :key="skill.id"
                class="rounded-md bg-slate-100 px-2 py-0.5 text-xs text-slate-700 dark:bg-slate-800 dark:text-slate-300"
            >
                {{ skill.name }}
            </span>
            <span
                v-if="remainingSkillsCount > 0"
                class="rounded-md bg-slate-100 px-2 py-0.5 text-xs text-slate-500 dark:bg-slate-800 dark:text-slate-400"
            >
                +{{ remainingSkillsCount }} more
            </span>
        </div>

        <div class="mt-auto pt-4">
            <Link
                :href="`/opportunities/${opportunity.id}`"
                class="inline-flex w-full items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm font-medium text-slate-800 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:hover:border-indigo-600 dark:hover:bg-indigo-950/50 dark:hover:text-indigo-300"
            >
                View Details
            </Link>
        </div>
    </article>
</template>
