<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, History } from '@lucide/vue';
import {
    history as historyParticipantAttempts,
    review as reviewParticipantAttempt,
} from '@/actions/App/Http/Controllers/ParticipantAttemptController';
import { index as participantExamsIndex } from '@/actions/App/Http/Controllers/ParticipantExamController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
            {
                title: 'Riwayat Ujian',
                href: historyParticipantAttempts().url,
            },
        ],
    },
});

interface ExamAttemptHistory {
    id: number;
    exam_title: string;
    attempt_number: number;
    status: 'submitted' | 'expired';
    submitted_at: string | null;
    score: string | null;
    can_review: boolean;
}

interface PaginatedHistory {
    data: ExamAttemptHistory[];
    current_page: number;
    last_page: number;
    total: number;
}

defineProps<{
    attempts: PaginatedHistory;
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
    <Head title="Riwayat Ujian" />

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Riwayat Ujian</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Percobaan ujian yang sudah selesai. Pembahasan tersedia
                    setelah hasil dibuka.
                </p>
            </div>
            <p class="text-sm text-muted-foreground">
                {{ attempts.total }} percobaan
            </p>
        </div>

        <div v-if="attempts.data.length" class="flex flex-col gap-3">
            <article
                v-for="attempt in attempts.data"
                :key="attempt.id"
                class="flex flex-col gap-4 rounded-xl border border-border bg-card p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex items-start gap-3">
                    <div class="rounded-lg bg-primary/10 p-2 text-primary">
                        <History class="size-5" />
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-semibold">
                                {{ attempt.exam_title }}
                            </h2>
                            <Badge
                                :variant="
                                    attempt.status === 'submitted'
                                        ? 'secondary'
                                        : 'outline'
                                "
                            >
                                {{
                                    attempt.status === 'submitted'
                                        ? 'Dikumpulkan'
                                        : 'Waktu habis'
                                }}
                            </Badge>
                        </div>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Percobaan ke-{{ attempt.attempt_number }}
                            <span class="px-1">·</span>
                            {{ formatDate(attempt.submitted_at) }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 sm:justify-end">
                    <p
                        v-if="attempt.score !== null"
                        class="text-sm font-semibold"
                    >
                        Nilai: {{ attempt.score }}
                    </p>
                    <Button
                        v-if="attempt.can_review"
                        as-child
                        variant="outline"
                        size="sm"
                    >
                        <Link
                            :href="
                                reviewParticipantAttempt({
                                    attempt: attempt.id,
                                }).url
                            "
                        >
                            Lihat Pembahasan
                            <ArrowRight class="ml-2 size-4" />
                        </Link>
                    </Button>
                    <span v-else class="text-sm text-muted-foreground">
                        Hasil belum dibuka
                    </span>
                </div>
            </article>
        </div>

        <div
            v-else
            class="rounded-xl border border-dashed border-border p-10 text-center"
        >
            <History class="mx-auto size-8 text-muted-foreground" />
            <h2 class="mt-3 font-semibold">Belum ada riwayat ujian</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Riwayat akan muncul setelah Anda menyelesaikan ujian.
            </p>
            <Button as-child variant="outline" class="mt-5">
                <Link :href="participantExamsIndex().url">
                    <ArrowLeft class="mr-2 size-4" />
                    Lihat Ujian Saya
                </Link>
            </Button>
        </div>

        <nav
            v-if="attempts.last_page > 1"
            class="flex items-center justify-between border-t border-border pt-4"
            aria-label="Navigasi riwayat ujian"
        >
            <Link
                v-if="attempts.current_page > 1"
                :href="
                    historyParticipantAttempts({
                        query: { page: attempts.current_page - 1 },
                    }).url
                "
                class="text-sm font-medium text-primary hover:underline"
            >
                Sebelumnya
            </Link>
            <span v-else class="text-sm text-muted-foreground">Sebelumnya</span>

            <span class="text-sm text-muted-foreground">
                Halaman {{ attempts.current_page }} dari
                {{ attempts.last_page }}
            </span>

            <Link
                v-if="attempts.current_page < attempts.last_page"
                :href="
                    historyParticipantAttempts({
                        query: { page: attempts.current_page + 1 },
                    }).url
                "
                class="text-sm font-medium text-primary hover:underline"
            >
                Selanjutnya
            </Link>
            <span v-else class="text-sm text-muted-foreground"
                >Selanjutnya</span
            >
        </nav>
    </div>
</template>
