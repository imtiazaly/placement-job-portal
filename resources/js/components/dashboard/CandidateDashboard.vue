<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    Briefcase,
    CheckCircle2,
    Clock,
    FileText,
    Sparkles,
    UserCheck,
} from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/dashboard/EmptyState.vue';
import KpiCard from '@/components/dashboard/KpiCard.vue';
import StatusBadge from '@/components/dashboard/StatusBadge.vue';
import type { CandidateDashboardStats } from '@/types';

type Props = {
    stats: CandidateDashboardStats;
    loading?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    loading: false,
});

const statusOrder = [
    { key: 'applied', label: 'Applied', barClass: 'bg-sky-500' },
    { key: 'shortlisted', label: 'Shortlisted', barClass: 'bg-indigo-500' },
    { key: 'interview', label: 'Interview', barClass: 'bg-amber-500' },
    { key: 'offered', label: 'Offered', barClass: 'bg-emerald-500' },
    { key: 'rejected', label: 'Rejected', barClass: 'bg-rose-500' },
    { key: 'withdrawn', label: 'Withdrawn', barClass: 'bg-slate-400' },
];

const statusBreakdown = computed(() => {
    const total = Math.max(props.stats.totalApplications, 1);

    return statusOrder.map((item) => {
        const count = props.stats.statusCounts[item.key] ?? 0;
        return {
            ...item,
            count,
            percent:
                props.stats.totalApplications > 0
                    ? Math.round((count / total) * 100)
                    : 0,
        };
    });
});

const formatDate = (iso: string | null): string => {
    if (!iso) {
        return 'Just now';
    }
    const date = new Date(iso);
    if (Number.isNaN(date.getTime())) {
        return iso;
    }
    return date.toLocaleDateString(undefined, {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
};
</script>

<template>
    <div class="space-y-6">
        <!-- Quick CTA Banner -->
        <section
            aria-label="Quick actions"
            class="flex flex-col gap-4 rounded-2xl border border-indigo-200/80 bg-gradient-to-r from-indigo-50 via-white to-sky-50 p-5 sm:flex-row sm:items-center sm:justify-between dark:border-indigo-900/60 dark:from-indigo-950/50 dark:via-slate-900 dark:to-sky-950/40"
        >
            <div class="min-w-0">
                <p
                    class="inline-flex items-center gap-1.5 text-xs font-semibold tracking-wide text-indigo-700 uppercase dark:text-indigo-300"
                >
                    <Sparkles class="h-3.5 w-3.5" aria-hidden="true" />
                    Candidate Workspace
                </p>
                <h2
                    class="mt-1 text-lg font-semibold text-slate-900 dark:text-slate-100"
                >
                    Track your placement progress in real time
                </h2>
                <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-400">
                    {{ stats.activeOpportunitiesCount }} active
                    {{
                        stats.activeOpportunitiesCount === 1
                            ? 'opportunity is'
                            : 'opportunities are'
                    }}
                    currently open for applications.
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                <Link
                    href="/opportunities"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
                >
                    <Briefcase class="h-4 w-4" aria-hidden="true" />
                    <span>Browse Opportunities</span>
                    <ArrowRight class="h-4 w-4" aria-hidden="true" />
                </Link>
            </div>
        </section>

        <!-- KPI Grid -->
        <section
            aria-label="Key metrics"
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4"
        >
            <KpiCard
                label="Profile Complete"
                :value="`${stats.profileCompleteness.percentage}%`"
                :hint="`${stats.profileCompleteness.completed} of ${stats.profileCompleteness.total} sections filled`"
                :icon="UserCheck"
                tone="emerald"
                :loading="loading"
            />
            <KpiCard
                label="Active Applications"
                :value="stats.activeApplications"
                hint="Applied, shortlisted, interview & offered"
                :icon="FileText"
                tone="indigo"
                :loading="loading"
            />
            <KpiCard
                label="Total Applications"
                :value="stats.totalApplications"
                hint="Across all statuses"
                :icon="CheckCircle2"
                tone="sky"
                :loading="loading"
            />
            <KpiCard
                label="Open Opportunities"
                :value="stats.activeOpportunitiesCount"
                hint="Published & before deadline"
                :icon="Briefcase"
                tone="amber"
                :loading="loading"
            />
        </section>

        <!-- Profile Completeness + Application Breakdown -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <!-- Profile Completeness Card -->
            <section
                aria-labelledby="profile-completeness-heading"
                class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2
                            id="profile-completeness-heading"
                            class="text-base font-semibold text-slate-900 dark:text-slate-100"
                        >
                            Profile Completeness
                        </h2>
                        <p
                            class="mt-0.5 text-sm text-slate-500 dark:text-slate-400"
                        >
                            A complete profile helps employers shortlist you
                            faster.
                        </p>
                    </div>
                    <span
                        class="text-xl font-bold text-indigo-600 tabular-nums dark:text-indigo-400"
                    >
                        {{ stats.profileCompleteness.percentage }}%
                    </span>
                </div>

                <div
                    role="progressbar"
                    :aria-valuenow="stats.profileCompleteness.percentage"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-label="Profile completeness percentage"
                    class="mt-4 h-3 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                >
                    <div
                        class="h-full rounded-full transition-all duration-500"
                        :class="
                            stats.profileCompleteness.percentage >= 80
                                ? 'bg-emerald-500'
                                : stats.profileCompleteness.percentage >= 50
                                  ? 'bg-indigo-500'
                                  : 'bg-amber-500'
                        "
                        :style="{
                            width: `${stats.profileCompleteness.percentage}%`,
                        }"
                    />
                </div>

                <div
                    v-if="stats.profileCompleteness.missingFields.length > 0"
                    class="mt-4"
                >
                    <p
                        class="text-xs font-medium text-slate-500 dark:text-slate-400"
                    >
                        Missing sections:
                    </p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <span
                            v-for="field in stats.profileCompleteness
                                .missingFields"
                            :key="field"
                            class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-800 ring-1 ring-amber-600/20 ring-inset dark:bg-amber-950/50 dark:text-amber-300 dark:ring-amber-500/30"
                        >
                            {{ field }}
                        </span>
                    </div>
                </div>
                <p
                    v-else
                    class="mt-4 flex items-center gap-2 text-sm font-medium text-emerald-700 dark:text-emerald-400"
                >
                    <CheckCircle2 class="h-4 w-4" aria-hidden="true" />
                    Your profile is 100% complete and ready for employers.
                </p>

                <div class="mt-5">
                    <Link
                        href="/candidate/profile"
                        class="inline-flex items-center gap-1.5 text-sm font-medium text-indigo-600 transition hover:text-indigo-700 focus:outline-none focus-visible:underline dark:text-indigo-400 dark:hover:text-indigo-300"
                    >
                        <span>
                            {{
                                stats.profileCompleteness.percentage === 100
                                    ? 'Review profile'
                                    : 'Complete your profile'
                            }}
                        </span>
                        <ArrowRight class="h-4 w-4" aria-hidden="true" />
                    </Link>
                </div>
            </section>

            <!-- Applications by Status -->
            <section
                aria-labelledby="applications-status-heading"
                class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
            >
                <h2
                    id="applications-status-heading"
                    class="text-base font-semibold text-slate-900 dark:text-slate-100"
                >
                    Applications by Status
                </h2>
                <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                    Live breakdown across every stage of your job search.
                </p>

                <div v-if="stats.totalApplications > 0" class="mt-4 space-y-3">
                    <div
                        v-for="item in statusBreakdown"
                        :key="item.key"
                        class="space-y-1.5"
                    >
                        <div class="flex items-center justify-between text-sm">
                            <StatusBadge :status="item.key" />
                            <span
                                class="font-medium text-slate-700 tabular-nums dark:text-slate-300"
                            >
                                {{ item.count }}
                            </span>
                        </div>
                        <div
                            class="h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                        >
                            <div
                                class="h-full rounded-full transition-all duration-500"
                                :class="item.barClass"
                                :style="{ width: `${item.percent}%` }"
                            />
                        </div>
                    </div>
                </div>

                <div v-else class="mt-4">
                    <EmptyState
                        :icon="FileText"
                        title="No applications yet"
                        description="Once you apply to opportunities, your status breakdown will appear here automatically."
                    >
                        <template #action>
                            <Link
                                href="/opportunities"
                                class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-indigo-700"
                            >
                                Explore Opportunities
                            </Link>
                        </template>
                    </EmptyState>
                </div>
            </section>
        </div>

        <!-- Recent Application Status Timeline -->
        <section
            aria-labelledby="recent-timeline-heading"
            class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
        >
            <div class="mb-4 flex items-center justify-between gap-2">
                <div>
                    <h2
                        id="recent-timeline-heading"
                        class="text-base font-semibold text-slate-900 dark:text-slate-100"
                    >
                        Recent Application Timeline
                    </h2>
                    <p
                        class="mt-0.5 text-sm text-slate-500 dark:text-slate-400"
                    >
                        Latest status updates recorded by employers.
                    </p>
                </div>
            </div>

            <ol
                v-if="stats.recentTimeline.length > 0"
                class="relative space-y-5 border-l border-slate-200 pl-5 dark:border-slate-700"
            >
                <li
                    v-for="item in stats.recentTimeline"
                    :key="item.id"
                    class="relative"
                >
                    <span
                        class="absolute top-1.5 -left-[25px] flex h-2.5 w-2.5 rounded-full bg-indigo-500 ring-4 ring-white dark:ring-slate-900"
                        aria-hidden="true"
                    />
                    <div
                        class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between"
                    >
                        <div class="min-w-0">
                            <p
                                class="text-sm font-semibold text-slate-900 dark:text-slate-100"
                            >
                                {{ item.opportunity_title }}
                            </p>
                            <p
                                class="text-xs text-slate-500 dark:text-slate-400"
                            >
                                {{ item.company_name }}
                            </p>
                        </div>
                        <div
                            class="flex flex-wrap items-center gap-2 text-xs text-slate-500 dark:text-slate-400"
                        >
                            <StatusBadge
                                v-if="item.from_status"
                                :status="item.from_status"
                            />
                            <span v-if="item.from_status" aria-hidden="true">
                                &rarr;
                            </span>
                            <StatusBadge :status="item.to_status" />
                        </div>
                    </div>
                    <p
                        v-if="item.note"
                        class="mt-1.5 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600 dark:bg-slate-800/70 dark:text-slate-300"
                    >
                        {{ item.note }}
                    </p>
                    <p
                        class="mt-1 flex items-center gap-1 text-xs text-slate-400"
                    >
                        <Clock class="h-3 w-3" aria-hidden="true" />
                        <span>{{ formatDate(item.created_at) }}</span>
                    </p>
                </li>
            </ol>

            <EmptyState
                v-else
                :icon="Clock"
                title="No status updates yet"
                description="Your recent application milestones and employer decisions will appear here in chronological order."
            />
        </section>
    </div>
</template>
