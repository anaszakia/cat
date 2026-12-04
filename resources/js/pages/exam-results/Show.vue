<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ClipboardCheck } from '@lucide/vue';
import { index as examResultsIndex } from '@/actions/App/Http/Controllers/ExamResultController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';

interface AttemptResult {
    id: number;
    attempt_number: number;
    status: 'in_progress' | 'submitted' | 'expired';
    score: string | null;
    started_at: string;
    submitted_at: string | null;
}

interface ParticipantResult {
    id: number;
    name: string;
    email: string;
    is_assigned: boolean;
    attempts: AttemptResult[];
}

defineProps<{
    exam: {
        id: number;
        title: string;
        question_package: string | null;
        starts_at: string;
        ends_at: string;
        duration_minutes: number;
        max_attempts: number;
        status: 'draft' | 'published' | 'closed';
        participants_count: number;
        attempts_count: number;
    };
    participants: ParticipantResult[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
            {
                title: 'Hasil Ujian',
                href: examResultsIndex().url,
            },
        ],
    },
});

function formatDate(value: string | null): string {
    if (value === null) {
        return '-';
    }

    return new Date(value).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

function statusLabel(status: AttemptResult['status']): string {
    return status === 'in_progress'
        ? 'Sedang dikerjakan'
        : status === 'expired'
          ? 'Waktu habis'
          : 'Dikumpulkan';
}
</script>

<template>
    <Head :title="`Hasil Ujian: ${exam.title}`" />

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <div>
            <Link
                :href="examResultsIndex().url"
                class="inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                Kembali ke daftar hasil ujian
            </Link>
            <div class="mt-3 flex items-start gap-3">
                <div class="rounded-lg bg-primary/10 p-3 text-primary">
                    <ClipboardCheck class="size-5" />
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        {{ exam.title }}
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Paket soal: {{ exam.question_package ?? '-' }}
                    </p>
                </div>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <section
                class="rounded-xl border border-sidebar-border bg-card p-4"
            >
                <p class="text-xs text-muted-foreground">Periode</p>
                <p class="mt-1 text-sm">{{ formatDate(exam.starts_at) }}</p>
                <p class="text-sm text-muted-foreground">
                    s.d. {{ formatDate(exam.ends_at) }}
                </p>
            </section>
            <section
                class="rounded-xl border border-sidebar-border bg-card p-4"
            >
                <p class="text-xs text-muted-foreground">Durasi</p>
                <p class="mt-1 text-sm">
                    {{ exam.duration_minutes }} menit · maksimal
                    {{ exam.max_attempts }} percobaan
                </p>
            </section>
            <section
                class="rounded-xl border border-sidebar-border bg-card p-4"
            >
                <p class="text-xs text-muted-foreground">Peserta ditugaskan</p>
                <p class="mt-1 text-sm">{{ exam.participants_count }}</p>
            </section>
            <section
                class="rounded-xl border border-sidebar-border bg-card p-4"
            >
                <p class="text-xs text-muted-foreground">Total percobaan</p>
                <p class="mt-1 text-sm">{{ exam.attempts_count }}</p>
            </section>
        </div>

        <section
            class="overflow-hidden rounded-xl border border-sidebar-border bg-card shadow-sm"
        >
            <div class="border-b border-sidebar-border px-5 py-4">
                <h2 class="font-semibold">Hasil Peserta</h2>
                <p class="text-sm text-muted-foreground">
                    Nilai dan status ditampilkan untuk setiap percobaan.
                </p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-muted/40 text-muted-foreground">
                        <tr>
                            <th class="px-5 py-3">Peserta</th>
                            <th class="px-5 py-3">Percobaan</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Nilai</th>
                            <th class="px-5 py-3">Mulai</th>
                            <th class="px-5 py-3">Selesai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sidebar-border">
                        <template
                            v-for="participant in participants"
                            :key="participant.id"
                        >
                            <tr v-if="participant.attempts.length === 0">
                                <td class="px-5 py-4">
                                    <p class="font-medium">
                                        {{ participant.name }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ participant.email }}
                                    </p>
                                </td>
                                <td class="px-5 py-4">-</td>
                                <td class="px-5 py-4">
                                    <Badge variant="outline">Belum mulai</Badge>
                                </td>
                                <td class="px-5 py-4">-</td>
                                <td class="px-5 py-4">-</td>
                                <td class="px-5 py-4">-</td>
                            </tr>
                            <tr
                                v-for="attempt in participant.attempts"
                                v-else
                                :key="attempt.id"
                            >
                                <td class="px-5 py-4">
                                    <p class="font-medium">
                                        {{ participant.name }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ participant.email }}
                                    </p>
                                    <p
                                        v-if="!participant.is_assigned"
                                        class="mt-1 text-xs text-muted-foreground"
                                    >
                                        Penugasan tidak aktif
                                    </p>
                                </td>
                                <td class="px-5 py-4">
                                    #{{ attempt.attempt_number }}
                                </td>
                                <td class="px-5 py-4">
                                    <Badge
                                        :variant="
                                            attempt.status === 'submitted'
                                                ? 'default'
                                                : 'secondary'
                                        "
                                    >
                                        {{ statusLabel(attempt.status) }}
                                    </Badge>
                                </td>
                                <td class="px-5 py-4">
                                    {{ attempt.score ?? '-' }}
                                </td>
                                <td class="px-5 py-4 text-xs">
                                    {{ formatDate(attempt.started_at) }}
                                </td>
                                <td class="px-5 py-4 text-xs">
                                    {{ formatDate(attempt.submitted_at) }}
                                </td>
                            </tr>
                        </template>
                        <tr v-if="participants.length === 0">
                            <td
                                colspan="6"
                                class="px-5 py-10 text-center text-muted-foreground"
                            >
                                Belum ada peserta atau percobaan pada ujian ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <div>
            <Button as-child variant="outline">
                <Link :href="examResultsIndex().url">Kembali</Link>
            </Button>
        </div>
    </div>
</template>
