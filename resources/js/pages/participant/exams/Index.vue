<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ClipboardCheck } from '@lucide/vue';
import { show as showParticipantExam } from '@/actions/App/Http/Controllers/ParticipantExamController';
import { Badge } from '@/components/ui/badge';

interface ParticipantExam {
    id: number;
    title: string;
    question_package: string | null;
    starts_at: string;
    ends_at: string;
    duration_minutes: number;
    max_attempts: number;
    attempts_used: number;
    status: string;
    active_attempt_id: number | null;
    latest_score: string | null;
}

interface PaginatedExams {
    data: ParticipantExam[];
    current_page: number;
    last_page: number;
    total: number;
}

defineProps<{ exams: PaginatedExams }>();

function formatDate(value: string): string {
    return new Date(value).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

function statusLabel(status: string): string {
    return (
        {
            upcoming: 'Akan datang',
            available: 'Tersedia',
            in_progress: 'Sedang dikerjakan',
            attempts_exhausted: 'Percobaan habis',
            closed: 'Ditutup',
            unavailable: 'Belum tersedia',
        }[status] ?? status
    );
}
</script>

<template>
    <Head title="Ujian Saya" />

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Ujian Saya</h1>
            <p class="text-sm text-muted-foreground">
                Daftar ujian yang ditugaskan kepada Anda.
            </p>
        </div>

        <div v-if="exams.data.length" class="grid gap-4 lg:grid-cols-2">
            <Link
                v-for="exam in exams.data"
                :key="exam.id"
                :href="showParticipantExam({ exam: exam.id }).url"
                class="rounded-xl border border-sidebar-border bg-card p-5 shadow-sm transition hover:border-primary/40 hover:shadow"
            >
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <div class="rounded-lg bg-primary/10 p-2 text-primary">
                            <ClipboardCheck class="h-5 w-5" />
                        </div>
                        <div>
                            <h2 class="font-semibold">{{ exam.title }}</h2>
                            <p class="mt-1 text-sm text-muted-foreground">
                                {{ exam.question_package ?? 'Paket soal' }}
                            </p>
                        </div>
                    </div>
                    <Badge
                        :variant="
                            exam.status === 'available' ||
                            exam.status === 'in_progress'
                                ? 'default'
                                : 'secondary'
                        "
                    >
                        {{ statusLabel(exam.status) }}
                    </Badge>
                </div>
                <dl class="mt-5 grid gap-3 text-xs sm:grid-cols-2">
                    <div>
                        <dt class="text-muted-foreground">Periode</dt>
                        <dd class="mt-1">
                            {{ formatDate(exam.starts_at) }} –
                            {{ formatDate(exam.ends_at) }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Durasi</dt>
                        <dd class="mt-1">{{ exam.duration_minutes }} menit</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Percobaan</dt>
                        <dd class="mt-1">
                            {{ exam.attempts_used }} dari
                            {{ exam.max_attempts }}
                        </dd>
                    </div>
                    <div v-if="exam.latest_score !== null">
                        <dt class="text-muted-foreground">Nilai terakhir</dt>
                        <dd class="mt-1 font-semibold">
                            {{ exam.latest_score }}
                        </dd>
                    </div>
                </dl>
            </Link>
        </div>
        <div
            v-else
            class="rounded-xl border border-dashed border-sidebar-border p-10 text-center text-sm text-muted-foreground"
        >
            Belum ada ujian yang ditugaskan kepada akun Anda.
        </div>
    </div>
</template>
