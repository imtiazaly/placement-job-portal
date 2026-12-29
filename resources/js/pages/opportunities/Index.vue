<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { RotateCcw, Search, SlidersHorizontal } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import OpportunityCard from '@/components/opportunities/OpportunityCard.vue';
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue';
import type { User } from '@/types';
import type {
    OpportunityFilters,
    PaginatedOpportunities,
} from '@/types/opportunity';

type Props = {
    opportunities: PaginatedOpportunities;
    filters: OpportunityFilters;
    cities: string[];
};

const props = defineProps<Props>();

const page = usePage();
const user = computed<User | null>(
    () => (page.props.auth as { user: User | null } | undefined)?.user ?? null,
);

const search = ref(props.filters.search ?? '');
const workMode = ref(props.filters.work_mode ?? 'all');
const city = ref(props.filters.city ?? 'all');
const type = ref(props.filters.type ?? 'all');

let debounceTimer: ReturnType<typeof setTimeout> | null = null;

const hasActiveFilters = computed<boolean>(
    () =>
        search.value.trim() !== '' ||
        workMode.value !== 'all' ||
        city.value !== 'all' ||
        type.value !== 'all',
);

const applyFilters = () => {
    const params: Record<string, string> = {};

    if (search.value.trim() !== '') {
        params.search = search.value.trim();
    }
    if (workMode.value !== 'all') {
        params.work_mode = workMode.value;
    }
    if (city.value !== 'all') {
        params.city = city.value;
    }
    if (type.value !== 'all') {
        params.type = type.value;
    }

    router.get('/opportunities', params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

watch(search, () => {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }
    debounceTimer = setTimeout(() => {
        applyFilters();
    }, 300);
});

const clearFilters = () => {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }
    search.value = '';
    workMode.value = 'all';
    city.value = 'all';
    type.value = 'all';
    router.get('/opportunities', {}, { preserveState: true, replace: true });
};

const cleanPaginationLabel = (label: string): string =>
    label
        .replace(/&laquo;/g, '«')
        .replace(/&raquo;/g, '»')
        .replace(/&amp;/g, '&')
        .trim();

onBeforeUnmount(() => {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }
});
</script>

<template>
    <Head title="Opportunities" />

    <component
        :is="user ? AuthenticatedLayout : 'div'"
        v-bind="
            user
                ? {
                      title: 'Opportunities',
                      subtitle: 'Discover active roles matched to your skills',
                  }
                : {
                      class: 'min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100',
                  }
        "
    >
        <!-- Guest top header -->
        <header
            v-if="!user"
            class="sticky top-0 z-20 border-b border-slate-200 bg-white/90 backdrop-blur-sm dark:border-slate-800 dark:bg-slate-900/90"
        >
            <div
                class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8"
            >
                <Link href="/" class="flex items-center gap-2 font-semibold">
                    <AppLogo />
                </Link>
                <div class="flex items-center gap-2">
                    <Link
                        href="/login"
                        class="rounded-lg px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                    >
                        Log in
                    </Link>
                    <Link
                        href="/register"
                        class="rounded-lg bg-indigo-600 px-3.5 py-1.5 text-sm font-medium text-white shadow-xs transition hover:bg-indigo-700"
                    >
                        Sign up
                    </Link>
                </div>
            </div>
        </header>

        <div
            :class="
                user
                    ? 'space-y-6'
                    : 'mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8'
            "
        >
            <div v-if="!user">
                <h1
                    class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-slate-100"
                >
                    Opportunities
                </h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Explore open internships and full-time roles across
                    Pakistan.
                </p>
            </div>

            <!-- Filter Bar -->
            <section
                aria-label="Filter opportunities"
                class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs sm:p-5 dark:border-slate-800 dark:bg-slate-900"
            >
                <div
                    class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12"
                >
                    <div class="relative sm:col-span-2 lg:col-span-5">
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400"
                            aria-hidden="true"
                        />
                        <input
                            v-model="search"
                            type="search"
                            aria-label="Search opportunities"
                            placeholder="Search by job title, company, or keyword..."
                            class="block w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-3.5 pl-10 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                        />
                    </div>

                    <div class="lg:col-span-2">
                        <select
                            v-model="workMode"
                            aria-label="Filter by work mode"
                            class="block w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                            @change="applyFilters"
                        >
                            <option value="all">All Work Modes</option>
                            <option value="remote">Remote</option>
                            <option value="hybrid">Hybrid</option>
                            <option value="onsite">Onsite</option>
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <select
                            v-model="city"
                            aria-label="Filter by city"
                            class="block w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                            @change="applyFilters"
                        >
                            <option value="all">All Cities</option>
                            <option
                                v-for="item in cities"
                                :key="item"
                                :value="item"
                            >
                                {{ item }}
                            </option>
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <select
                            v-model="type"
                            aria-label="Filter by job type"
                            class="block w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100"
                            @change="applyFilters"
                        >
                            <option value="all">All Types</option>
                            <option value="full_time">Full Time</option>
                            <option value="part_time">Part Time</option>
                            <option value="internship">Internship</option>
                            <option value="contract">Contract</option>
                        </select>
                    </div>

                    <div class="flex items-center lg:col-span-1">
                        <button
                            v-if="hasActiveFilters"
                            type="button"
                            class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                            @click="clearFilters"
                        >
                            <RotateCcw class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Reset</span>
                        </button>
                        <div
                            v-else
                            class="hidden w-full items-center justify-center text-slate-400 lg:flex"
                            aria-hidden="true"
                        >
                            <SlidersHorizontal class="h-4 w-4" />
                        </div>
                    </div>
                </div>
            </section>

            <!-- Results summary -->
            <div
                class="flex flex-wrap items-center justify-between gap-2 text-sm text-slate-600 dark:text-slate-400"
            >
                <p>
                    <template v-if="opportunities.total > 0">
                        Showing
                        <span
                            class="font-semibold text-slate-900 dark:text-slate-100"
                        >
                            {{ opportunities.from }}–{{ opportunities.to }}
                        </span>
                        of
                        <span
                            class="font-semibold text-slate-900 dark:text-slate-100"
                        >
                            {{ opportunities.total }}
                        </span>
                        active opportunities
                    </template>
                    <template v-else>
                        No matching opportunities found
                    </template>
                </p>
            </div>

            <!-- Cards Grid -->
            <div
                v-if="opportunities.data.length > 0"
                class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3"
            >
                <OpportunityCard
                    v-for="opportunity in opportunities.data"
                    :key="opportunity.id"
                    :opportunity="opportunity"
                />
            </div>

            <!-- Empty State -->
            <div
                v-else
                class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center dark:border-slate-700 dark:bg-slate-900"
            >
                <p
                    class="text-base font-semibold text-slate-900 dark:text-slate-100"
                >
                    No opportunities match your filters
                </p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Try adjusting your search keywords or resetting the active
                    filters.
                </p>
                <button
                    v-if="hasActiveFilters"
                    type="button"
                    class="mt-4 inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700"
                    @click="clearFilters"
                >
                    <RotateCcw class="h-4 w-4" aria-hidden="true" />
                    Clear all filters
                </button>
            </div>

            <!-- Pagination -->
            <nav
                v-if="opportunities.last_page > 1"
                aria-label="Pagination"
                class="flex flex-wrap items-center justify-center gap-1.5 pt-2"
            >
                <template
                    v-for="(link, index) in opportunities.links"
                    :key="index"
                >
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        preserve-scroll
                        class="inline-flex min-w-9 items-center justify-center rounded-lg border px-3 py-1.5 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                        :class="
                            link.active
                                ? 'border-indigo-600 bg-indigo-600 text-white'
                                : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800'
                        "
                    >
                        {{ cleanPaginationLabel(link.label) }}
                    </Link>
                    <span
                        v-else
                        class="inline-flex min-w-9 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-sm text-slate-400 dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-600"
                    >
                        {{ cleanPaginationLabel(link.label) }}
                    </span>
                </template>
            </nav>
        </div>
    </component>
</template>
