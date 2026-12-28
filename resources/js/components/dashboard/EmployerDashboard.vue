<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    Briefcase,
    Building2,
    CheckCircle2,
    Clock,
    Plus,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/dashboard/EmptyState.vue';
import KpiCard from '@/components/dashboard/KpiCard.vue';
import StatusBadge from '@/components/dashboard/StatusBadge.vue';
import type { EmployerDashboardStats } from '@/types';

type Props = {
    stats: EmployerDashboardStats;
    loading?: boolean;
};

const props = withDefaults(defineProps<Props>(), {
    loading: false,
});

const funnelStages = computed(() => {
    const total = Math.max(props.stats.applicants.total, 1);

    const items = [
        {
            key: 'applied',
            label: 'Applied',
            count: props.stats.applicants.applied,
            barClass: 'bg-sky-500',
        },
        {
            key: 'shortlisted',
            label: 'Shortlisted',
            count: props.stats.applicants.shortlisted,
            barClass: 'bg-indigo-500',
        },
        {
            key: 'interview',
            label: 'Interview',
            count: props.stats.applicants.interview,
            barClass: 'bg-amber-500',
        },
        {
            key: 'offered',
            label: 'Offered / Hired',
            count: props.stats.applicants.offered,
            barClass: 'bg-emerald-500',
        },
        {
            key: 'rejected',
            label: 'Rejected',
            count: props.stats.applicants.rejected,
            barClass: 'bg-rose-500',
        },
    ];

    return items.map((item) => ({
        ...item,
        percent:
            props.stats.applicants.total > 0
                ? Math.round((item.count / total) * 100)
                : 0,
    }));
});

const formatDate = (dateString: string | null): string => {
    if (!dateString) {
        return 'No deadline';
    }
    const date = new Date(dateString);
    if (Number.isNaN(date.getTime())) {
        return dateString;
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
        <!-- Employer Quick Action Banner -->
        <section
            aria-label="Employer quick actions"
            class="flex flex-col gap-4 rounded-2xl border border-indigo-200/80 bg-gradient-to-r from-indigo-50 via-white to-emerald-50 p-5 sm:flex-row sm:items-center sm:justify-between dark:border-indigo-900/60 dark:from-indigo-950/50 dark:via-slate-900 dark:to-emerald-950/30"
        >
            <div class="min-w-0">
                <p
                    class="inline-flex items-center gap-1.5 text-xs font-semibold tracking-wide text-indigo-700 uppercase dark:text-indigo-300"
                >
                    <Building2 class="h-3.5 w-3.5" aria-hidden="true" />
                    Employer Workspace
                </p>
                <h2
                    class="mt-1 text-lg font-semibold text-slate-900 dark:text-slate-100"
                >
                    Manage job listings and applicant pipeline
                </h2>
                <p class="mt-0.5 text-sm text-slate-600 dark:text-slate-400">
                    Tracking {{ stats.companiesCount }}
                    {{ stats.companiesCount === 1 ? 'company' : 'companies' }}
                    and {{ stats.jobs.total }} total opportunities.
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-2">
                <Link
                    href="/opportunities"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
                >
                    <Plus class="h-4 w-4" aria-hidden="true" />
                    <span>Post Opportunity</span>
                </Link>
            </div>
        </section>

        <!-- KPI Grid -->
        <section
            aria-label="Employer key metrics"
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4"
        >
            <KpiCard
                label="Published Jobs"
                :value="stats.jobs.published"
                :hint="`${stats.jobs.closed} closed`"
                :icon="CheckCircle2"
                tone="emerald"
                :loading="loading"
            />
            <KpiCard
                label="Pending Jobs"
                :value="stats.jobs.pending"
                hint="Draft & paused listings"
                :icon="Clock"
                tone="amber"
                :loading="loading"
            />
            <KpiCard
                label="Total Applicants"
                :value="stats.applicants.total"
                hint="Across all listings"
                :icon="Users"
                tone="indigo"
                :loading="loading"
            />
            <KpiCard
                label="Shortlisted / Offered"
                :value="stats.applicants.shortlisted + stats.applicants.offered"
                :hint="`${stats.applicants.shortlisted} shortlisted, ${stats.applicants.offered} offered`"
                :icon="Briefcase"
                tone="sky"
                :loading="loading"
            />
        </section>

        <!-- Hiring Funnel + Recent Opportunities -->
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
            <!-- Hiring Funnel Summary -->
            <section
                aria-labelledby="hiring-funnel-heading"
                class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs xl:col-span-2 dark:border-slate-800 dark:bg-slate-900"
            >
                <h2
                    id="hiring-funnel-heading"
                    class="text-base font-semibold text-slate-900 dark:text-slate-100"
                >
                    Hiring Funnel Summary
                </h2>
                <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">
                    Real applicant progression from applied to offered.
                </p>

                <div v-if="stats.applicants.total > 0" class="mt-5 space-y-4">
                    <div
                        v-for="stage in funnelStages"
                        :key="stage.key"
                        class="space-y-1.5"
                    >
                        <div class="flex items-center justify-between text-sm">
                            <span
                                class="font-medium text-slate-700 dark:text-slate-300"
                            >
                                {{ stage.label }}
                            </span>
                            <span
                                class="text-xs font-semibold text-slate-600 tabular-nums dark:text-slate-400"
                            >
                                {{ stage.count }} ({{ stage.percent }}%)
                            </span>
                        </div>
                        <div
                            class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"
                        >
                            <div
                                class="h-full rounded-full transition-all duration-500"
                                :class="stage.barClass"
                                :style="{ width: `${stage.percent}%` }"
                            />
                        </div>
                    </div>
                </div>

                <div v-else class="mt-4">
                    <EmptyState
                        :icon="Users"
                        title="No applicants yet"
                        description="Once candidates apply to your published jobs, funnel conversion bars will appear here."
                    />
                </div>
            </section>

            <!-- Recent Opportunities (Table on md+, Cards on mobile) -->
            <section
                aria-labelledby="recent-opportunities-heading"
                class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs xl:col-span-3 dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="mb-4 flex items-center justify-between gap-2">
                    <div>
                        <h2
                            id="recent-opportunities-heading"
                            class="text-base font-semibold text-slate-900 dark:text-slate-100"
                        >
                            Recent Opportunities
                        </h2>
                        <p
                            class="mt-0.5 text-sm text-slate-500 dark:text-slate-400"
                        >
                            Latest job postings and applicant counts.
                        </p>
                    </div>
                </div>

                <template v-if="stats.recentOpportunities.length > 0">
                    <!-- Mobile Card View (375px safe, zero horizontal overflow) -->
                    <ul class="space-y-3 md:hidden">
                        <li
                            v-for="job in stats.recentOpportunities"
                            :key="job.id"
                            class="rounded-xl border border-slate-200 p-4 dark:border-slate-800"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p
                                        class="truncate text-sm font-semibold text-slate-900 dark:text-slate-100"
                                    >
                                        {{ job.title }}
                                    </p>
                                    <p
                                        class="truncate text-xs text-slate-500 dark:text-slate-400"
                                    >
                                        {{ job.company_name }}
                                    </p>
                                </div>
                                <StatusBadge :status="job.status" />
                            </div>
                            <div
                                class="mt-3 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400"
                            >
                                <span class="tabular-nums">
                                    {{ job.applications_count }}
                                    {{
                                        job.applications_count === 1
                                            ? 'applicant'
                                            : 'applicants'
                                    }}
                                </span>
                                <span>{{ formatDate(job.deadline_at) }}</span>
                            </div>
                        </li>
                    </ul>

                    <!-- Desktop Table View -->
                    <div class="hidden overflow-x-auto md:block">
                        <table class="w-full border-collapse text-left text-sm">
                            <thead>
                                <tr
                                    class="border-b border-slate-200 text-xs font-medium tracking-wide text-slate-500 uppercase dark:border-slate-800 dark:text-slate-400"
                                >
                                    <th class="pr-4 pb-3">Opportunity</th>
                                    <th class="pr-4 pb-3">Status</th>
                                    <th class="pr-4 pb-3 text-right">
                                        Applicants
                                    </th>
                                    <th class="pb-3 text-right">Deadline</th>
                                </tr>
                            </thead>
                            <tbody
                                class="divide-y divide-slate-100 dark:divide-slate-800"
                            >
                                <tr
                                    v-for="job in stats.recentOpportunities"
                                    :key="job.id"
                                    class="transition hover:bg-slate-50/70 dark:hover:bg-slate-800/40"
                                >
                                    <td class="py-3 pr-4">
                                        <p
                                            class="font-medium text-slate-900 dark:text-slate-100"
                                        >
                                            {{ job.title }}
                                        </p>
                                        <p
                                            class="text-xs text-slate-500 dark:text-slate-400"
                                        >
                                            {{ job.company_name }}
                                        </p>
                                    </td>
                                    <td class="py-3 pr-4">
                                        <StatusBadge :status="job.status" />
                                    </td>
                                    <td
                                        class="py-3 pr-4 text-right font-medium text-slate-700 tabular-nums dark:text-slate-300"
                                    >
                                        {{ job.applications_count }}
                                    </td>
                                    <td
                                        class="py-3 text-right text-xs text-slate-500 dark:text-slate-400"
                                    >
                                        {{ formatDate(job.deadline_at) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </template>

                <EmptyState
                    v-else
                    :icon="Briefcase"
                    title="No opportunities posted yet"
                    description="Create your first job listing to start receiving applications from candidates."
                >
                    <template #action>
                        <Link
                            href="/opportunities"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-indigo-700"
                        >
                            <Plus class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Post Opportunity</span>
                        </Link>
                    </template>
                </EmptyState>
            </section>
        </div>
    </div>
</template>
