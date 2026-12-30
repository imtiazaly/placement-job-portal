<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    Briefcase,
    Building2,
    CheckCircle2,
    Info,
    LayoutGrid,
    LogOut,
    Menu,
    Settings,
    User as UserIcon,
    X,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import { dashboard, logout } from '@/routes';
import { edit as editProfile } from '@/routes/profile';
import type { FlashMessages, User, UserRole } from '@/types';

type Props = {
    title?: string;
    subtitle?: string;
};

defineProps<Props>();

const page = usePage();
const mobileMenuOpen = ref(false);
const dismissedFlash = ref(false);

const user = computed<User | null>(
    () => (page.props.auth as { user: User | null } | undefined)?.user ?? null,
);

const role = computed<UserRole>(() => user.value?.role ?? 'candidate');

const roleLabel = computed<string>(() => {
    const labels: Record<UserRole, string> = {
        candidate: 'Candidate',
        employer: 'Employer',
        admin: 'Admin',
    };
    return labels[role.value] ?? 'Member';
});

const roleBadgeClass = computed<string>(() => {
    const classes: Record<UserRole, string> = {
        candidate:
            'bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-950/60 dark:text-sky-300 dark:ring-sky-500/30',
        employer:
            'bg-indigo-50 text-indigo-700 ring-indigo-600/20 dark:bg-indigo-950/60 dark:text-indigo-300 dark:ring-indigo-500/30',
        admin: 'bg-amber-50 text-amber-800 ring-amber-600/20 dark:bg-amber-950/60 dark:text-amber-300 dark:ring-amber-500/30',
    };
    return classes[role.value] ?? classes.candidate;
});

const flash = computed<FlashMessages>(
    () => (page.props.flash as FlashMessages | undefined) ?? {},
);

const activeFlash = computed<{
    type: 'success' | 'error' | 'status';
    message: string;
} | null>(() => {
    if (dismissedFlash.value) {
        return null;
    }
    if (flash.value.error) {
        return { type: 'error', message: flash.value.error };
    }
    if (flash.value.success) {
        return { type: 'success', message: flash.value.success };
    }
    if (flash.value.status) {
        return { type: 'status', message: flash.value.status };
    }
    return null;
});

watch(
    () => [flash.value.success, flash.value.error, flash.value.status],
    () => {
        dismissedFlash.value = false;
    },
);

const navItems = computed(() => {
    const items = [
        {
            label: 'Dashboard',
            href: dashboard().url,
            icon: LayoutGrid,
            active: page.url.startsWith('/dashboard'),
        },
        {
            label: 'Opportunities',
            href: '/opportunities',
            icon: Briefcase,
            active: page.url.startsWith('/opportunities'),
        },
    ];

    if (role.value === 'candidate') {
        items.push({
            label: 'My Profile',
            href: '/candidate/profile',
            icon: UserIcon,
            active: page.url.startsWith('/candidate/profile'),
        });
    } else {
        items.push({
            label: 'Companies',
            href: '/companies',
            icon: Building2,
            active: page.url.startsWith('/companies'),
        });
    }

    items.push({
        label: 'Settings',
        href: editProfile().url,
        icon: Settings,
        active: page.url.startsWith('/settings'),
    });

    return items;
});

const closeMobileMenu = () => {
    mobileMenuOpen.value = false;
};

const handleKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape' && mobileMenuOpen.value) {
        closeMobileMenu();
    }
};

const handleLogout = () => {
    router.flushAll();
};

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <div
        class="min-h-screen overflow-x-hidden bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100"
    >
        <!-- Mobile slide-over backdrop -->
        <Transition
            enter-active-class="transition-opacity duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="mobileMenuOpen"
                class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-xs lg:hidden"
                aria-hidden="true"
                @click="closeMobileMenu"
            />
        </Transition>

        <!-- Mobile slide-over drawer -->
        <Transition
            enter-active-class="transition-transform duration-200 ease-out"
            enter-from-class="-translate-x-full"
            enter-to-class="translate-x-0"
            leave-active-class="transition-transform duration-150 ease-in"
            leave-from-class="translate-x-0"
            leave-to-class="-translate-x-full"
        >
            <aside
                v-if="mobileMenuOpen"
                aria-label="Mobile navigation"
                class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] flex-col border-r border-slate-200 bg-white shadow-xl lg:hidden dark:border-slate-800 dark:bg-slate-900"
            >
                <div
                    class="flex h-16 items-center justify-between border-b border-slate-200 px-5 dark:border-slate-800"
                >
                    <Link
                        :href="dashboard()"
                        class="flex items-center gap-2 font-semibold tracking-tight"
                        @click="closeMobileMenu"
                    >
                        <AppLogo />
                    </Link>
                    <button
                        type="button"
                        aria-label="Close navigation menu"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100"
                        @click="closeMobileMenu"
                    >
                        <X class="h-5 w-5" aria-hidden="true" />
                    </button>
                </div>

                <nav aria-label="Main navigation" class="flex-1 space-y-1 p-4">
                    <Link
                        v-for="item in navItems"
                        :key="item.href"
                        :href="item.href"
                        class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                        :class="
                            item.active
                                ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100'
                        "
                        @click="closeMobileMenu"
                    >
                        <component
                            :is="item.icon"
                            class="h-4 w-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span>{{ item.label }}</span>
                    </Link>
                </nav>

                <div
                    class="border-t border-slate-200 p-4 dark:border-slate-800"
                >
                    <div v-if="user" class="mb-3 flex items-center gap-3">
                        <div
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-sm font-semibold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300"
                            aria-hidden="true"
                        >
                            {{ user.name.charAt(0).toUpperCase() }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p
                                class="truncate text-sm font-medium text-slate-900 dark:text-slate-100"
                            >
                                {{ user.name }}
                            </p>
                            <p
                                class="truncate text-xs text-slate-500 dark:text-slate-400"
                            >
                                {{ user.email }}
                            </p>
                        </div>
                    </div>
                    <Link
                        :href="logout()"
                        method="post"
                        as="button"
                        class="flex w-full items-center justify-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                        @click="handleLogout"
                    >
                        <LogOut class="h-4 w-4" aria-hidden="true" />
                        <span>Log out</span>
                    </Link>
                </div>
            </aside>
        </Transition>

        <!-- Desktop fixed sidebar -->
        <aside
            aria-label="Sidebar navigation"
            class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r border-slate-200 bg-white lg:flex dark:border-slate-800 dark:bg-slate-900"
        >
            <div
                class="flex h-16 items-center border-b border-slate-200 px-5 dark:border-slate-800"
            >
                <Link
                    :href="dashboard()"
                    class="flex items-center gap-2 font-semibold tracking-tight"
                >
                    <AppLogo />
                </Link>
            </div>

            <nav aria-label="Main navigation" class="flex-1 space-y-1 p-4">
                <Link
                    v-for="item in navItems"
                    :key="item.href"
                    :href="item.href"
                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                    :class="
                        item.active
                            ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100'
                    "
                >
                    <component
                        :is="item.icon"
                        class="h-4 w-4 shrink-0"
                        aria-hidden="true"
                    />
                    <span>{{ item.label }}</span>
                </Link>
            </nav>

            <div class="border-t border-slate-200 p-4 dark:border-slate-800">
                <div v-if="user" class="mb-3 flex items-center gap-3">
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-sm font-semibold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300"
                        aria-hidden="true"
                    >
                        {{ user.name.charAt(0).toUpperCase() }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p
                            class="truncate text-sm font-medium text-slate-900 dark:text-slate-100"
                        >
                            {{ user.name }}
                        </p>
                        <p
                            class="truncate text-xs text-slate-500 dark:text-slate-400"
                        >
                            {{ user.email }}
                        </p>
                    </div>
                </div>
                <Link
                    :href="logout()"
                    method="post"
                    as="button"
                    class="flex w-full items-center justify-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                    @click="handleLogout"
                >
                    <LogOut class="h-4 w-4" aria-hidden="true" />
                    <span>Log out</span>
                </Link>
            </div>
        </aside>

        <!-- Main content wrapper -->
        <div class="flex min-w-0 flex-col lg:pl-64">
            <header
                class="sticky top-0 z-20 flex h-16 items-center justify-between gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur-sm sm:px-6 lg:px-8 dark:border-slate-800 dark:bg-slate-900/90"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        aria-label="Open navigation menu"
                        :aria-expanded="mobileMenuOpen"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 lg:hidden dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                        @click="mobileMenuOpen = true"
                    >
                        <Menu class="h-5 w-5" aria-hidden="true" />
                    </button>

                    <div class="min-w-0">
                        <h1
                            v-if="title"
                            class="truncate text-base font-semibold tracking-tight text-slate-900 sm:text-lg dark:text-slate-100"
                        >
                            {{ title }}
                        </h1>
                        <p
                            v-if="subtitle"
                            class="hidden truncate text-xs text-slate-500 sm:block dark:text-slate-400"
                        >
                            {{ subtitle }}
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                    <span
                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset"
                        :class="roleBadgeClass"
                    >
                        {{ roleLabel }}
                    </span>
                    <slot name="header-actions" />
                </div>
            </header>

            <!-- Flash notification banner -->
            <div
                v-if="activeFlash"
                class="px-4 pt-4 sm:px-6 lg:px-8"
                :role="activeFlash.type === 'error' ? 'alert' : 'status'"
                aria-live="polite"
            >
                <div
                    class="flex items-start justify-between gap-3 rounded-xl border px-4 py-3 text-sm"
                    :class="
                        activeFlash.type === 'error'
                            ? 'border-red-200 bg-red-50 text-red-800 dark:border-red-900/60 dark:bg-red-950/50 dark:text-red-200'
                            : activeFlash.type === 'success'
                              ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-900/60 dark:bg-emerald-950/50 dark:text-emerald-200'
                              : 'border-sky-200 bg-sky-50 text-sky-800 dark:border-sky-900/60 dark:bg-sky-950/50 dark:text-sky-200'
                    "
                >
                    <div class="flex items-start gap-2.5">
                        <AlertCircle
                            v-if="activeFlash.type === 'error'"
                            class="mt-0.5 h-4 w-4 shrink-0"
                            aria-hidden="true"
                        />
                        <CheckCircle2
                            v-else-if="activeFlash.type === 'success'"
                            class="mt-0.5 h-4 w-4 shrink-0"
                            aria-hidden="true"
                        />
                        <Info
                            v-else
                            class="mt-0.5 h-4 w-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span>{{ activeFlash.message }}</span>
                    </div>
                    <button
                        type="button"
                        aria-label="Dismiss notification"
                        class="rounded-md p-0.5 opacity-70 transition hover:opacity-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-current"
                        @click="dismissedFlash = true"
                    >
                        <X class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>
            </div>

            <main class="min-w-0 flex-1 p-4 sm:p-6 lg:p-8">
                <slot />
            </main>
        </div>
    </div>
</template>
