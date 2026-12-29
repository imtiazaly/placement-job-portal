<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { FileText, Upload, X } from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

type Props = {
    open: boolean;
    opportunityId: number;
    opportunityTitle: string;
    companyName: string;
    existingResumeUrl?: string | null;
};

const props = defineProps<Props>();

const emit = defineEmits<{
    (event: 'close'): void;
}>();

const fileInputRef = ref<HTMLInputElement | null>(null);
const clientFileError = ref<string | null>(null);

const form = useForm<{
    cover_letter: string;
    resume: File | null;
}>({
    cover_letter: '',
    resume: null,
});

const MAX_FILE_BYTES = 2 * 1024 * 1024;

const resetFile = () => {
    form.resume = null;
    clientFileError.value = null;
    if (fileInputRef.value) {
        fileInputRef.value.value = '';
    }
};

const closeModal = () => {
    if (form.processing) {
        return;
    }
    emit('close');
};

const handleFileChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    clientFileError.value = null;
    form.clearErrors('resume');

    if (!file) {
        form.resume = null;
        return;
    }

    const isPdf =
        file.type === 'application/pdf' ||
        file.name.toLowerCase().endsWith('.pdf');

    if (!isPdf) {
        clientFileError.value = 'Only PDF resumes are accepted.';
        resetFile();
        return;
    }

    if (file.size > MAX_FILE_BYTES) {
        clientFileError.value = 'Your resume file must not exceed 2 MB.';
        resetFile();
        return;
    }

    form.resume = file;
};

const submitApplication = () => {
    if (clientFileError.value) {
        return;
    }

    form.post(`/opportunities/${props.opportunityId}/apply`, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            form.reset();
            resetFile();
            emit('close');
        },
    });
};

const handleKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape' && props.open) {
        closeModal();
    }
};

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) {
            clientFileError.value = null;
        }
    },
);

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition-opacity duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="open"
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
                role="dialog"
                aria-modal="true"
                aria-labelledby="apply-modal-title"
                @click.self="closeModal"
            >
                <div
                    class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900"
                >
                    <div
                        class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4 dark:border-slate-800"
                    >
                        <div class="min-w-0">
                            <h2
                                id="apply-modal-title"
                                class="text-base font-semibold text-slate-900 sm:text-lg dark:text-slate-100"
                            >
                                Apply for {{ opportunityTitle }}
                            </h2>
                            <p
                                class="mt-0.5 text-xs text-slate-500 dark:text-slate-400"
                            >
                                {{ companyName }}
                            </p>
                        </div>
                        <button
                            type="button"
                            aria-label="Close modal"
                            class="rounded-lg p-1.5 text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-slate-100"
                            :disabled="form.processing"
                            @click="closeModal"
                        >
                            <X class="h-5 w-5" aria-hidden="true" />
                        </button>
                    </div>

                    <form
                        class="space-y-5 p-5"
                        @submit.prevent="submitApplication"
                    >
                        <div>
                            <label
                                for="cover_letter"
                                class="block text-sm font-medium text-slate-800 dark:text-slate-200"
                            >
                                Cover Letter
                                <span class="text-red-500">*</span>
                            </label>
                            <textarea
                                id="cover_letter"
                                v-model="form.cover_letter"
                                rows="5"
                                required
                                minlength="20"
                                placeholder="Tell the employer why you are a strong fit for this role..."
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs placeholder:text-slate-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:placeholder:text-slate-500"
                                :class="
                                    form.errors.cover_letter
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-500/20'
                                        : ''
                                "
                            />
                            <div
                                class="mt-1.5 flex items-center justify-between gap-2"
                            >
                                <p
                                    v-if="form.errors.cover_letter"
                                    class="text-xs font-medium text-red-600 dark:text-red-400"
                                >
                                    {{ form.errors.cover_letter }}
                                </p>
                                <p
                                    v-else
                                    class="text-xs text-slate-500 dark:text-slate-400"
                                >
                                    Minimum 20 characters
                                </p>
                                <span
                                    class="shrink-0 text-xs text-slate-400 dark:text-slate-500"
                                >
                                    {{ form.cover_letter.length }} / 3000
                                </span>
                            </div>
                        </div>

                        <div>
                            <label
                                for="resume"
                                class="block text-sm font-medium text-slate-800 dark:text-slate-200"
                            >
                                Resume (PDF, optional)
                            </label>

                            <div
                                class="mt-1.5 flex flex-col gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 p-4 dark:border-slate-700 dark:bg-slate-950/60"
                            >
                                <div
                                    class="flex flex-wrap items-center justify-between gap-2"
                                >
                                    <label
                                        for="resume"
                                        class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 shadow-xs transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                                    >
                                        <Upload
                                            class="h-3.5 w-3.5"
                                            aria-hidden="true"
                                        />
                                        <span>{{
                                            form.resume
                                                ? 'Replace PDF'
                                                : 'Choose PDF'
                                        }}</span>
                                    </label>
                                    <input
                                        id="resume"
                                        ref="fileInputRef"
                                        type="file"
                                        accept=".pdf,application/pdf"
                                        class="sr-only"
                                        @change="handleFileChange"
                                    />
                                    <span
                                        class="text-xs text-slate-500 dark:text-slate-400"
                                    >
                                        Max 2 MB
                                    </span>
                                </div>

                                <div
                                    v-if="form.resume"
                                    class="flex items-center justify-between gap-2 rounded-lg bg-white px-3 py-2 text-xs text-slate-700 ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-200 dark:ring-slate-700"
                                >
                                    <div
                                        class="flex min-w-0 items-center gap-2"
                                    >
                                        <FileText
                                            class="h-4 w-4 shrink-0 text-indigo-500"
                                            aria-hidden="true"
                                        />
                                        <span class="truncate">{{
                                            form.resume.name
                                        }}</span>
                                    </div>
                                    <button
                                        type="button"
                                        class="shrink-0 font-medium text-red-600 hover:underline dark:text-red-400"
                                        @click="resetFile"
                                    >
                                        Remove
                                    </button>
                                </div>

                                <p
                                    v-else-if="existingResumeUrl"
                                    class="text-xs text-slate-500 dark:text-slate-400"
                                >
                                    Leave blank to use your saved profile
                                    resume.
                                </p>
                            </div>

                            <p
                                v-if="clientFileError || form.errors.resume"
                                class="mt-1.5 text-xs font-medium text-red-600 dark:text-red-400"
                            >
                                {{ clientFileError || form.errors.resume }}
                            </p>

                            <div
                                v-if="form.progress"
                                class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800"
                            >
                                <div
                                    class="h-full bg-indigo-600 transition-all"
                                    :style="{
                                        width: `${form.progress.percentage}%`,
                                    }"
                                />
                            </div>
                        </div>

                        <div
                            class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 sm:flex-row sm:justify-end dark:border-slate-800"
                        >
                            <button
                                type="button"
                                class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 disabled:opacity-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                :disabled="form.processing"
                                @click="closeModal"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60"
                                :disabled="form.processing"
                            >
                                {{
                                    form.processing
                                        ? 'Submitting...'
                                        : 'Submit Application'
                                }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
