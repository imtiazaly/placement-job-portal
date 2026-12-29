<script setup lang="ts">
import { Head, Link, usePage } from "@inertiajs/vue3";
import {
    ArrowLeft,
    BadgeCheck,
    Briefcase,
    Building2,
    CalendarClock,
    CheckCircle2,
    ExternalLink,
    Globe,
    Lock,
    MapPin,
    Wallet,
} from "@lucide/vue";
import { computed, ref } from "vue";
import AppLogo from "@/components/AppLogo.vue";
import ApplyModal from "@/components/opportunities/ApplyModal.vue";
import AuthenticatedLayout from "@/layouts/AuthenticatedLayout.vue";
import type { User } from "@/types";
import type {
    OpportunityApplicationState,
    OpportunityDetail,
} from "@/types/opportunity";

type Props = {
    opportunity: OpportunityDetail;
    applicationState: OpportunityApplicationState;
};

const props = defineProps<Props>();

const page = usePage();
const user = computed<User | null>(
    () => (page.props.auth as { user: User | null } | undefined)?.user ?? null,
);

const applyModalOpen = ref(false);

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

const deadlineInfo = computed<{ label: string; urgent: boolean } | null>(() => {
    if (!props.opportunity.deadline_at) {
        return null;
    }
    const deadline = new Date(`${props.opportunity.deadline_at}T23:59:59`);
    const diffDays = Math.ceil(
        (deadline.getTime() - Date.now()) / (1000 * 60 * 60 * 24),
    );
    if (diffDays < 0) {
        return { label: "Application deadline passed", urgent: true };
    }
    if (diffDays === 0) {
        return { label: "Closes today", urgent: true };
    }
    if (diffDays === 1) {
        return { label: "1 day remaining", urgent: true };
    }
    return { label: `${diffDays} days remaining`, urgent: diffDays <= 5 };
});

const requiredSkills = computed(() =>
    props.opportunity.skills.filter((skill) => skill.is_required !== false),
);

const preferredSkills = computed(() =>
    props.opportunity.skills.filter((skill) => skill.is_required === false),
);
</script>

<template>
    <Head :title="opportunity.title" />

    <component
        :is="user ? AuthenticatedLayout : 'div'"
        v-bind="
            user
                ? {
                      title: opportunity.title,
                      subtitle: opportunity.company.name,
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
                class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8"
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
                    ? 'mx-auto max-w-6xl space-y-6'
                    : 'mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8'
            "
        >
            <div>
                <Link
                    href="/opportunities"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-400"
                >
                    <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                    Back to Opportunities
                </Link>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Main role details -->
                <div class="space-y-6 lg:col-span-2">
                    <section
                        class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:p-7 dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div
                            class="flex flex-wrap items-start justify-between gap-3"
                        >
                            <div class="min-w-0">
                                <div
                                    class="flex items-center gap-1.5 text-sm font-medium text-slate-600 dark:text-slate-400"
                                >
                                    <span>{{ opportunity.company.name }}</span>
                                    <BadgeCheck
                                        v-if="opportunity.company.is_verified"
                                        class="h-4 w-4 shrink-0 text-sky-500"
                                        aria-label="Verified company"
                                    />
                                </div>
                                <h1
                                    class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl dark:text-slate-100"
                                >
                                    {{ opportunity.title }}
                                </h1>
                            </div>

                            <span
                                class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-600/20 dark:bg-indigo-950/60 dark:text-indigo-300 dark:ring-indigo-500/30"
                            >
                                {{ formatLabel(opportunity.work_mode) }}
                            </span>
                        </div>

                        <div
                            class="mt-5 grid grid-cols-1 gap-3 border-t border-slate-200 pt-5 text-sm text-slate-600 sm:grid-cols-2 dark:border-slate-800 dark:text-slate-300"
                        >
                            <div class="flex items-center gap-2">
                                <Briefcase
                                    class="h-4 w-4 shrink-0 text-slate-400"
                                    aria-hidden="true"
                                />
                                <span>{{ formatLabel(opportunity.type) }}</span>
                            </div>
                            <div
                                v-if="opportunity.location"
                                class="flex items-center gap-2"
                            >
                                <MapPin
                                    class="h-4 w-4 shrink-0 text-slate-400"
                                    aria-hidden="true"
                                />
                                <span>{{ opportunity.location }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <Wallet
                                    class="h-4 w-4 shrink-0 text-slate-400"
                                    aria-hidden="true"
                                />
                                <span
                                    class="font-medium text-slate-900 dark:text-slate-100"
                                >
                                    {{ salaryRange }}
                                </span>
                            </div>
                            <div
                                v-if="deadlineInfo"
                                class="flex items-center gap-2"
                                :class="
                                    deadlineInfo.urgent
                                        ? 'font-medium text-amber-700 dark:text-amber-400'
                                        : ''
                                "
                            >
                                <CalendarClock
                                    class="h-4 w-4 shrink-0"
                                    aria-hidden="true"
                                />
                                <span>{{ deadlineInfo.label }}</span>
                            </div>
                        </div>
                    </section>

                    <section
                        class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:p-7 dark:border-slate-800 dark:bg-slate-900"
                    >
                        <h2
                            class="text-base font-semibold text-slate-900 sm:text-lg dark:text-slate-100"
                        >
                            Role Description
                        </h2>
                        <div
                            class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-700 dark:text-slate-300"
                        >
                            {{ opportunity.description }}
                        </div>
                    </section>

                    <section
                        v-if="opportunity.skills.length > 0"
                        class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:p-7 dark:border-slate-800 dark:bg-slate-900"
                    >
                        <h2
                            class="text-base font-semibold text-slate-900 sm:text-lg dark:text-slate-100"
                        >
                            Skills & Technologies
                        </h2>

                        <div v-if="requiredSkills.length" class="mt-4">
                            <p
                                class="text-xs font-medium tracking-wide text-slate-500 uppercase dark:text-slate-400"
                            >
                                Required
                            </p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <span
                                    v-for="skill in requiredSkills"
                                    :key="skill.id"
                                    class="rounded-lg bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700 ring-1 ring-inset ring-indigo-600/20 dark:bg-indigo-950/60 dark:text-indigo-300 dark:ring-indigo-500/30"
                                >
                                    {{ skill.name }}
                                </span>
                            </div>
                        </div>

                        <div v-if="preferredSkills.length" class="mt-4">
                            <p
                                class="text-xs font-medium tracking-wide text-slate-500 uppercase dark:text-slate-400"
                            >
                                Nice to have
                            </p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <span
                                    v-for="skill in preferredSkills"
                                    :key="skill.id"
                                    class="rounded-lg bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                >
                                    {{ skill.name }}
                                </span>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- Sidebar: Apply Card & Company Info -->
                <aside class="space-y-6">
                    <section
                        class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
                    >
                        <h2
                            class="text-base font-semibold text-slate-900 dark:text-slate-100"
                        >
                            Application
                        </h2>

                        <p
                            v-if="opportunity.deadline_at"
                            class="mt-1 text-xs text-slate-500 dark:text-slate-400"
                        >
                            Deadline: {{ opportunity.deadline_at }}
                        </p>

                        <div class="mt-4">
                            <div
                                v-if="applicationState.hasApplied"
                                class="flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-sm text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/50 dark:text-emerald-200"
                            >
                                <CheckCircle2
                                    class="mt-0.5 h-5 w-5 shrink-0"
                                    aria-hidden="true"
                                />
                                <div>
                                    <p class="font-semibold">Already Applied</p>
                                    <p
                                        v-if="applicationState.appliedStatus"
                                        class="mt-0.5 text-xs opacity-90"
                                    >
                                        Status:
                                        {{
                                            formatLabel(
                                                applicationState.appliedStatus,
                                            )
                                        }}
                                    </p>
                                </div>
                            </div>

                            <div
                                v-else-if="applicationState.isClosed"
                                class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-slate-100 p-3.5 text-sm text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                            >
                                <Lock
                                    class="mt-0.5 h-5 w-5 shrink-0"
                                    aria-hidden="true"
                                />
                                <div>
                                    <p class="font-semibold">
                                        Closed / Expired
                                    </p>
                                    <p class="mt-0.5 text-xs opacity-80">
                                        This role is no longer accepting
                                        applications.
                                    </p>
                                </div>
                            </div>

                            <button
                                v-else-if="applicationState.canApply"
                                type="button"
                                class="inline-flex w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                                @click="applyModalOpen = true"
                            >
                                Apply Now
                            </button>

                            <Link
                                v-else-if="!user"
                                href="/login"
                                class="inline-flex w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                            >
                                Sign in to Apply
                            </Link>

                            <p
                                v-else
                                class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-300"
                            >
                                Only candidate accounts can submit job
                                applications.
                            </p>
                        </div>
                    </section>

                    <section
                        class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900"
                    >
                        <div class="flex items-center gap-2">
                            <Building2
                                class="h-4 w-4 text-slate-400"
                                aria-hidden="true"
                            />
                            <h2
                                class="text-base font-semibold text-slate-900 dark:text-slate-100"
                            >
                                About {{ opportunity.company.name }}
                            </h2>
                        </div>

                        <p
                            v-if="opportunity.company.industry"
                            class="mt-2 text-xs font-medium text-indigo-600 dark:text-indigo-400"
                        >
                            {{ opportunity.company.industry }}
                        </p>

                        <p
                            v-if="opportunity.company.description"
                            class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300"
                        >
                            {{ opportunity.company.description }}
                        </p>

                        <p
                            v-if="opportunity.company.location"
                            class="mt-3 flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400"
                        >
                            <MapPin
                                class="h-3.5 w-3.5 shrink-0"
                                aria-hidden="true"
                            />
                            {{ opportunity.company.location }}
                        </p>

                        <a
                            v-if="opportunity.company.website"
                            :href="opportunity.company.website"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-3 inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-400"
                        >
                            <Globe class="h-3.5 w-3.5" aria-hidden="true" />
                            Visit website
                            <ExternalLink class="h-3 w-3" aria-hidden="true" />
                        </a>
                    </section>
                </aside>
            </div>
        </div>

        <ApplyModal
            :open="applyModalOpen"
            :opportunity-id="opportunity.id"
            :opportunity-title="opportunity.title"
            :company-name="opportunity.company.name"
            :existing-resume-url="applicationState.existingResumeUrl"
            @close="applyModalOpen = false"
        />
    </component>
</template>
