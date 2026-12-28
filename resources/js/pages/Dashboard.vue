<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { RefreshCw } from '@lucide/vue';
import { computed, ref } from 'vue';
import CandidateDashboard from '@/components/dashboard/CandidateDashboard.vue';
import EmployerDashboard from '@/components/dashboard/EmployerDashboard.vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';
import type {
    CandidateDashboardStats,
    EmployerDashboardStats,
    UserRole,
} from '@/types';

type Props = {
    role: UserRole;
    candidateStats?: CandidateDashboardStats;
    employerStats?: EmployerDashboardStats;
};

const props = defineProps<Props>();

const isRefreshing = ref(false);

const pageTitle = computed(() => {
    if (props.role === 'candidate') {
        return 'Candidate Dashboard';
    }
    if (props.role === 'admin') {
        return 'Admin Overview';
    }
    return 'Employer Dashboard';
});

const pageSubtitle = computed(() => {
    if (props.role === 'candidate') {
        return 'Profile progress, applications, and latest status updates.';
    }
    return 'Job listings, applicant counts, and hiring funnel summary.';
});

const refreshDashboard = () => {
    isRefreshing.value = true;
    router.reload({
        only: ['candidateStats', 'employerStats'],
        onFinish: () => {
            isRefreshing.value = false;
        },
    });
};
</script>

<template>
    <Head :title="pageTitle" />

    <AuthenticatedLayout :title="pageTitle" :subtitle="pageSubtitle">
        <template #header-actions>
            <button
                type="button"
                :disabled="isRefreshing"
                :aria-busy="isRefreshing"
                aria-label="Refresh dashboard data"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 shadow-xs transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                @click="refreshDashboard"
            >
                <RefreshCw
                    class="h-3.5 w-3.5"
                    :class="{ 'animate-spin': isRefreshing }"
                    aria-hidden="true"
                />
                <span class="hidden sm:inline">
                    {{ isRefreshing ? 'Refreshing...' : 'Refresh' }}
                </span>
            </button>
        </template>

        <CandidateDashboard
            v-if="role === 'candidate' && candidateStats"
            :stats="candidateStats"
            :loading="isRefreshing"
        />

        <EmployerDashboard
            v-else-if="employerStats"
            :stats="employerStats"
            :loading="isRefreshing"
        />
    </AuthenticatedLayout>
</template>
