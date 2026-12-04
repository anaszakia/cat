<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Check,
    ChevronLeft,
    ChevronRight,
    Clock3,
    Send,
} from '@lucide/vue';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { toast } from 'vue-sonner';
import {
    show as showAttempt,
    submit as submitAttempt,
    updateAnswers,
} from '@/actions/App/Http/Controllers/ParticipantAttemptController';
import { index as participantExamsIndex } from '@/actions/App/Http/Controllers/ParticipantExamController';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import AppLayout from '@/layouts/AppLayout.vue';
import ExamLayout from '@/layouts/app/ExamLayout.vue';

defineOptions({
    layout: (page: { attempt: { status: string } }) =>
        page.attempt.status === 'in_progress' ? ExamLayout : AppLayout,
});

interface AttemptQuestion {
    id: number;
    content: string;
    options: { id: number; content: string }[];
}

const props = defineProps<{
    attempt: {
        id: number;
        status: string;
        started_at: string;
        expires_at: string;
        exam_title: string;
        results_visible: boolean;
        score: string | null;
    };
    questions: AttemptQuestion[];
    answers: Record<string, number | null>;
}>();

const answers = ref<Record<string, number | null>>({ ...props.answers });
const currentQuestionIndex = ref(0);
const secondsRemaining = ref(
    Math.max(
        0,
        Math.floor((Date.parse(props.attempt.expires_at) - Date.now()) / 1000),
    ),
);
const saveForm = useForm({
    answers: { ...props.answers } as Record<string, number | null>,
});
const submitForm = useForm({});
const isSubmitting = ref(false);
const isSubmitConfirmationOpen = ref(false);
let countdown: ReturnType<typeof setInterval> | undefined;
let saveTimeout: ReturnType<typeof setTimeout> | undefined;

const currentQuestion = computed(
    () =>
        props.questions[currentQuestionIndex.value] ?? {
            id: 0,
            content: '',
            options: [],
        },
);
const formattedRemainingTime = computed(() => {
    const hours = Math.floor(secondsRemaining.value / 3600);
    const minutes = Math.floor((secondsRemaining.value % 3600) / 60);
    const seconds = secondsRemaining.value % 60;
    return [hours, minutes, seconds]
        .map((part) => part.toString().padStart(2, '0'))
        .join(':');
});

function saveAnswers(): void {
    if (props.attempt.status !== 'in_progress' || isSubmitting.value) {
        return;
    }

    saveForm.answers = { ...answers.value };
    saveForm.post(updateAnswers({ attempt: props.attempt.id }).url, {
        preserveScroll: true,
        onError: () =>
            toast.error(
                saveForm.errors.answers ?? 'Jawaban belum berhasil disimpan.',
            ),
    });
}

function chooseOption(questionId: number, optionId: number): void {
    answers.value = { ...answers.value, [questionId]: optionId };

    if (saveTimeout) {
        clearTimeout(saveTimeout);
    }

    saveTimeout = setTimeout(saveAnswers, 250);
}

function submitExam(): void {
    if (isSubmitting.value || props.attempt.status !== 'in_progress') {
        return;
    }

    isSubmitting.value = true;
    if (saveTimeout) {
        clearTimeout(saveTimeout);
    }
    saveForm.answers = { ...answers.value };
    saveForm.post(updateAnswers({ attempt: props.attempt.id }).url, {
        preserveScroll: true,
        onSuccess: () => {
            submitForm.post(submitAttempt({ attempt: props.attempt.id }).url, {
                onSuccess: () => (isSubmitConfirmationOpen.value = false),
                onError: () => {
                    isSubmitting.value = false;
                    toast.error('Ujian belum berhasil dikumpulkan.');
                },
            });
        },
        onError: () => {
            isSubmitting.value = false;
            toast.error('Jawaban terakhir belum berhasil disimpan.');
        },
    });
}

function openSubmitConfirmation(): void {
    if (props.attempt.status === 'in_progress' && !isSubmitting.value) {
        isSubmitConfirmationOpen.value = true;
    }
}

onMounted(() => {
    if (props.attempt.status !== 'in_progress') {
        return;
    }

    countdown = setInterval(() => {
        secondsRemaining.value = Math.max(
            0,
            Math.floor(
                (Date.parse(props.attempt.expires_at) - Date.now()) / 1000,
            ),
        );
        if (secondsRemaining.value === 0) {
            submitExam();
        }
    }, 1000);
});

onUnmounted(() => {
    if (countdown) {
        clearInterval(countdown);
    }
    if (saveTimeout) {
        clearTimeout(saveTimeout);
    }
});
</script>

<template>
    <Head :title="attempt.exam_title" />

    <div
        class="mx-auto flex w-full flex-1 flex-col gap-5 p-4 sm:p-6"
        :class="attempt.status === 'in_progress' ? 'max-w-none' : 'max-w-5xl'"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <Link
                    :href="participantExamsIndex().url"
                    class="inline-flex items-center gap-2 text-xs text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft class="h-3.5 w-3.5" />
                    Ujian saya
                </Link>
                <h1 class="mt-2 text-xl font-bold sm:text-2xl">
                    {{ attempt.exam_title }}
                </h1>
            </div>
            <div
                v-if="attempt.status === 'in_progress'"
                class="flex items-center gap-2 rounded-lg border px-3 py-2 font-mono text-lg tabular-nums"
            >
                <Clock3 class="h-4 w-4" />
                <span>{{ formattedRemainingTime }}</span>
            </div>
            <div
                v-else
                class="rounded-lg border bg-muted/40 px-3 py-2 text-sm font-medium"
            >
                {{
                    attempt.status === 'expired'
                        ? 'Waktu habis'
                        : 'Ujian dikumpulkan'
                }}
            </div>
        </div>

        <section
            v-if="attempt.status !== 'in_progress'"
            class="rounded-xl border border-sidebar-border bg-card p-8 text-center shadow-sm"
        >
            <h2 class="text-xl font-semibold">Ujian selesai</h2>
            <p
                v-if="attempt.results_visible"
                class="mt-3 text-muted-foreground"
            >
                Nilai Anda:
                <strong class="text-foreground">{{
                    attempt.score ?? '0.00'
                }}</strong>
            </p>
            <p v-else class="mt-3 text-sm text-muted-foreground">
                Hasil belum dipublikasikan.
            </p>
            <Link :href="participantExamsIndex().url" class="mt-6 inline-flex">
                <Button variant="outline">Kembali ke ujian saya</Button>
            </Link>
        </section>

        <template v-else>
            <div class="grid flex-1 gap-5 lg:grid-cols-[minmax(0,1fr)_260px]">
                <section
                    class="rounded-xl border border-sidebar-border bg-card p-5 shadow-sm sm:p-7"
                >
                    <div
                        class="flex items-center justify-between text-xs text-muted-foreground"
                    >
                        <span
                            >Soal {{ currentQuestionIndex + 1 }} dari
                            {{ questions.length }}</span
                        >
                        <span>{{
                            saveForm.processing
                                ? 'Menyimpan...'
                                : 'Penyimpanan otomatis aktif'
                        }}</span>
                    </div>
                    <h2 class="mt-5 text-lg font-medium whitespace-pre-wrap">
                        {{ currentQuestion?.content }}
                    </h2>
                    <fieldset class="mt-6 flex flex-col gap-3">
                        <legend class="sr-only">Pilih jawaban</legend>
                        <label
                            v-for="(
                                option, optionIndex
                            ) in currentQuestion?.options"
                            :key="option.id"
                            class="flex cursor-pointer items-start gap-3 rounded-lg border border-sidebar-border p-4 transition hover:bg-muted/40"
                            :class="
                                answers[currentQuestion.id] === option.id
                                    ? 'border-primary bg-primary/5'
                                    : ''
                            "
                        >
                            <input
                                type="radio"
                                :name="`question-${currentQuestion.id}`"
                                :value="option.id"
                                :checked="
                                    answers[currentQuestion.id] === option.id
                                "
                                class="mt-0.5 size-4 accent-primary"
                                @change="
                                    chooseOption(currentQuestion.id, option.id)
                                "
                            />
                            <span class="flex-1 text-sm"
                                ><strong class="mr-2"
                                    >{{
                                        String.fromCharCode(65 + optionIndex)
                                    }}.</strong
                                >{{ option.content }}</span
                            >
                        </label>
                    </fieldset>
                    <div class="mt-8 flex justify-between gap-3">
                        <Button
                            variant="outline"
                            :disabled="currentQuestionIndex === 0"
                            @click="currentQuestionIndex--"
                        >
                            <ChevronLeft class="mr-1 h-4 w-4" />Sebelumnya
                        </Button>
                        <Button
                            v-if="currentQuestionIndex < questions.length - 1"
                            @click="currentQuestionIndex++"
                        >
                            Berikutnya<ChevronRight class="ml-1 h-4 w-4" />
                        </Button>
                        <Button
                            v-else
                            :disabled="isSubmitting"
                            @click="openSubmitConfirmation"
                        >
                            <Send class="mr-2 h-4 w-4" />Kumpulkan
                        </Button>
                    </div>
                </section>

                <aside class="flex flex-col gap-4">
                    <section
                        class="rounded-xl border border-sidebar-border bg-card p-4 shadow-sm"
                    >
                        <h2 class="text-sm font-semibold">Navigasi Soal</h2>
                        <div class="mt-3 grid grid-cols-5 gap-2">
                            <Button
                                v-for="(question, index) in questions"
                                :key="question.id"
                                size="sm"
                                variant="outline"
                                class="relative"
                                :class="[
                                    currentQuestionIndex === index
                                        ? 'border-primary ring-1 ring-primary'
                                        : '',
                                    answers[question.id] !== null &&
                                    answers[question.id] !== undefined
                                        ? 'bg-emerald-500/10'
                                        : '',
                                ]"
                                @click="currentQuestionIndex = index"
                            >
                                {{ index + 1 }}
                                <Check
                                    v-if="
                                        answers[question.id] !== null &&
                                        answers[question.id] !== undefined
                                    "
                                    class="absolute -top-1 -right-1 h-3 w-3 text-emerald-600"
                                />
                            </Button>
                        </div>
                    </section>
                    <Button
                        class="w-full"
                        :disabled="isSubmitting"
                        @click="openSubmitConfirmation"
                    >
                        Kumpulkan Ujian
                    </Button>
                </aside>
            </div>
        </template>

        <Dialog v-model:open="isSubmitConfirmationOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Konfirmasi Kumpulkan Ujian</DialogTitle>
                    <DialogDescription>
                        Setelah dikumpulkan, jawaban tidak dapat diubah. Yakin
                        ingin mengumpulkan ujian sekarang?
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <DialogClose as-child>
                        <Button
                            type="button"
                            variant="outline"
                            :disabled="isSubmitting"
                        >
                            Kembali ke ujian
                        </Button>
                    </DialogClose>
                    <Button
                        type="button"
                        :disabled="isSubmitting"
                        @click="submitExam"
                    >
                        {{
                            isSubmitting
                                ? 'Mengumpulkan...'
                                : 'Ya, Kumpulkan Ujian'
                        }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
