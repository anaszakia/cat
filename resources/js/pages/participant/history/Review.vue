<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Check, X } from '@lucide/vue';
import { history as historyParticipantAttempts } from '@/actions/App/Http/Controllers/ParticipantAttemptController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

interface ReviewOption {
    id: number;
    content: string;
    is_correct: boolean;
    is_selected: boolean;
}

interface ReviewQuestion {
    number: number;
    content: string;
    selected_option_id: number | null;
    is_correct: boolean;
    explanation: string | null;
    options: ReviewOption[];
}

defineProps<{
    attempt: {
        id: number;
        exam_title: string;
        attempt_number: number;
        status: 'submitted' | 'expired';
        submitted_at: string | null;
        score: string | null;
    };
    questions: ReviewQuestion[];
}>();

function formatDate(value: string | null): string {
    if (value === null) {
        return 'Waktu tidak tersedia';
    }

    return new Date(value).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}
</script>

<template>
    <Head :title="`Pembahasan - ${attempt.exam_title}`" />

    <div class="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 sm:p-6">
        <div>
            <Link
                :href="historyParticipantAttempts().url"
                class="inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                Kembali ke Riwayat Ujian
            </Link>
            <div
                class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
            >
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        {{ attempt.exam_title }}
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Percobaan ke-{{ attempt.attempt_number }}
                        <span class="px-1">·</span>
                        {{ formatDate(attempt.submitted_at) }}
                    </p>
                </div>
                <Badge variant="secondary" class="w-fit text-sm">
                    Nilai: {{ attempt.score ?? '0.00' }}
                </Badge>
            </div>
        </div>

        <div class="flex flex-col gap-4">
            <section
                v-for="question in questions"
                :key="question.number"
                class="rounded-xl border border-border bg-card p-5 shadow-sm sm:p-6"
            >
                <div
                    class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between"
                >
                    <div>
                        <p
                            class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                        >
                            Soal {{ question.number }}
                        </p>
                        <h2 class="mt-2 font-medium whitespace-pre-wrap">
                            {{ question.content }}
                        </h2>
                    </div>
                    <Badge
                        :variant="
                            question.is_correct
                                ? 'secondary'
                                : question.selected_option_id === null
                                  ? 'outline'
                                  : 'destructive'
                        "
                        class="w-fit"
                    >
                        {{
                            question.selected_option_id === null
                                ? 'Tidak dijawab'
                                : question.is_correct
                                  ? 'Benar'
                                  : 'Salah'
                        }}
                    </Badge>
                </div>

                <div class="mt-5 flex flex-col gap-2">
                    <div
                        v-for="(option, optionIndex) in question.options"
                        :key="option.id"
                        class="flex flex-col gap-2 rounded-lg border p-3 sm:flex-row sm:items-center sm:justify-between"
                        :class="
                            option.is_correct
                                ? 'border-emerald-500/60 bg-emerald-500/5'
                                : option.is_selected
                                  ? 'border-destructive/60 bg-destructive/5'
                                  : 'border-border'
                        "
                    >
                        <div class="flex items-start gap-3 text-sm">
                            <span class="font-semibold">
                                {{ String.fromCharCode(65 + optionIndex) }}.
                            </span>
                            <span class="whitespace-pre-wrap">{{
                                option.content
                            }}</span>
                        </div>
                        <div class="flex flex-wrap gap-2 sm:justify-end">
                            <Badge v-if="option.is_correct" variant="secondary">
                                <Check class="mr-1 size-3" />
                                Jawaban benar
                            </Badge>
                            <Badge
                                v-if="option.is_selected"
                                :variant="
                                    option.is_correct
                                        ? 'outline'
                                        : 'destructive'
                                "
                            >
                                <X
                                    v-if="!option.is_correct"
                                    class="mr-1 size-3"
                                />
                                Jawaban Anda
                            </Badge>
                        </div>
                    </div>
                </div>

                <div class="mt-5 rounded-lg bg-muted/50 p-4">
                    <h3 class="text-sm font-semibold">Pembahasan</h3>
                    <p
                        v-if="question.explanation"
                        class="mt-2 text-sm whitespace-pre-wrap text-muted-foreground"
                    >
                        {{ question.explanation }}
                    </p>
                    <p v-else class="mt-2 text-sm text-muted-foreground">
                        Pembahasan belum tersedia untuk soal ini.
                    </p>
                </div>
            </section>
        </div>

        <Button as-child variant="outline" class="self-start">
            <Link :href="historyParticipantAttempts().url">
                <ArrowLeft class="mr-2 size-4" />
                Kembali ke Riwayat
            </Link>
        </Button>
    </div>
</template>
