<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Activity as ActivityIcon,
    ArrowRight,
    ArrowUpRight,
    BarChart3,
    BookOpenCheck,
    CheckCircle2,
    ClipboardCheck,
    Clock,
    FileQuestion,
    History,
    Layers,
    Shield,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import { index as activitiesIndex } from '@/actions/App/Http/Controllers/ActivityLogController';
import {
    index as examsIndex,
    show as examShow,
} from '@/actions/App/Http/Controllers/ExamController';
import {
    index as examResultsIndex,
    show as examResultsShow,
} from '@/actions/App/Http/Controllers/ExamResultController';
import {
    index as packagesIndex,
    show as packageShow,
} from '@/actions/App/Http/Controllers/QuestionPackageController';
import { index as rolesIndex } from '@/actions/App/Http/Controllers/RoleController';
import { index as usersIndex } from '@/actions/App/Http/Controllers/UserController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { usePermission } from '@/composables/usePermission';
import { dashboard } from '@/routes';
import type { Auth } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

interface ExamSummary {
    id: number;
    title: string;
    question_package: string | null;
    starts_at: string;
    ends_at: string;
    duration_minutes: number;
    status: 'draft' | 'published' | 'closed';
    is_ongoing: boolean;
    participants_count: number;
    attempts_count: number;
}

interface AttemptSummary {
    id: number;
    exam_id: number;
    exam_title: string;
    participant_name: string;
    participant_email: string;
    attempt_number: number;
    status: 'in_progress' | 'submitted' | 'expired';
    score: number | null;
    started_at: string;
    submitted_at: string | null;
}

interface QuestionPackageSummary {
    id: number;
    name: string;
    questions_count: number;
    exams_count: number;
}

interface ActivityItem {
    id: number;
    description: string;
    created_at: string;
    causer?: {
        id: number;
        name: string;
        email: string;
    } | null;
}

const props = defineProps<{
    stats: {
        total_question_packages: number;
        total_questions: number;
        total_exams: number;
        active_exams: number;
        published_exams: number;
        draft_exams: number;
        closed_exams: number;
        total_users: number;
        total_participants: number;
        active_participants: number;
        in_progress_attempts: number;
        completed_attempts: number;
        average_score: number | null;
    };
    recentExams: ExamSummary[];
    recentAttempts: AttemptSummary[];
    questionPackagesSummary: QuestionPackageSummary[];
    recentActivities?: ActivityItem[];
}>();

const page = usePage<{ auth: Auth }>();
const currentUser = computed(() => page.props.auth?.user);
const { can, hasRole } = usePermission();

const canViewPackages = computed(
    () => hasRole('Super Admin') || can('question-packages.view'),
);
const canViewExams = computed(
    () => hasRole('Super Admin') || can('exams.view'),
);
const canViewUsers = computed(
    () => hasRole('Super Admin') || can('users.view'),
);
const canViewRoles = computed(
    () => hasRole('Super Admin') || can('roles.view'),
);
const canViewActivities = computed(
    () => hasRole('Super Admin') || can('activities.view'),
);

const greeting = computed(() => {
    const hour = new Date().getHours();
    if (hour < 11) return 'Selamat pagi';
    if (hour < 15) return 'Selamat siang';
    if (hour < 18) return 'Selamat sore';
    return 'Selamat malam';
});

const todayFormatted = computed(() => {
    return new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(new Date());
});

const averageScoreDisplay = computed(() => {
    if (props.stats.average_score === null) {
        return '-';
    }

    return props.stats.average_score.toLocaleString('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    });
});

function formatDateTime(value: string): string {
    return new Date(value).toLocaleString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function formatTimeAgo(dateStr: string): string {
    const diff = Math.floor(
        (new Date().getTime() - new Date(dateStr).getTime()) / 1000,
    );
    if (diff < 60) return 'Baru saja';
    if (diff < 3600) return `${Math.floor(diff / 60)} mnt lalu`;
    if (diff < 86400) return `${Math.floor(diff / 3600)} jam lalu`;
    return `${Math.floor(diff / 86400)} hari lalu`;
}

function getInitials(name: string): string {
    return name
        .split(' ')
        .map((n) => n[0])
        .slice(0, 2)
        .join('')
        .toUpperCase();
}

function examStatusLabel(exam: ExamSummary): string {
    if (exam.is_ongoing) {
        return 'Berlangsung';
    }
    if (exam.status === 'published') {
        return 'Terbit';
    }
    if (exam.status === 'closed') {
        return 'Ditutup';
    }
    return 'Draft';
}

function examStatusClasses(exam: ExamSummary): string {
    if (exam.is_ongoing) {
        return 'border-emerald-500/40 bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300';
    }
    if (exam.status === 'published') {
        return 'border-sky-500/40 bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300';
    }
    if (exam.status === 'closed') {
        return 'border-border bg-muted text-muted-foreground';
    }
    return 'border-amber-500/40 bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300';
}

function attemptStatusLabel(status: AttemptSummary['status']): string {
    if (status === 'in_progress') {
        return 'Sedang Ujian';
    }
    if (status === 'expired') {
        return 'Kedaluwarsa';
    }
    return 'Selesai';
}

function attemptStatusClasses(status: AttemptSummary['status']): string {
    if (status === 'in_progress') {
        return 'border-amber-500/40 bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300';
    }
    if (status === 'expired') {
        return 'border-border bg-muted text-muted-foreground';
    }
    return 'border-emerald-500/40 bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300';
}
</script>

<template>
    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <Head title="Dashboard Admin" />

        <!-- Top Header & Context Bar -->
        <div
            class="flex flex-col gap-3 border-b border-border/60 pb-5 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <div
                    class="flex flex-wrap items-center gap-2 text-xs font-medium text-muted-foreground"
                >
                    <span>{{ todayFormatted }}</span>
                    <span>•</span>
                    <span
                        class="inline-flex items-center gap-1.5 font-semibold text-emerald-700 dark:text-emerald-400"
                    >
                        <span
                            class="size-2 animate-pulse rounded-full bg-emerald-500"
                        />
                        Sistem Ujian CAT Aktif
                    </span>
                </div>
                <h1
                    class="mt-1 text-2xl font-bold tracking-tight text-foreground"
                >
                    {{ greeting }}, {{ currentUser?.name }}
                </h1>
                <p class="mt-0.5 text-xs text-muted-foreground">
                    Pantau bank soal, jadwal ujian aktif, sesi peserta, dan
                    rekap hasil CBT secara terpusat.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <Button
                    v-if="canViewPackages"
                    as-child
                    variant="outline"
                    size="sm"
                    class="h-9 text-xs"
                >
                    <Link :href="packagesIndex().url">
                        <BookOpenCheck
                            class="mr-1.5 size-3.5 text-muted-foreground"
                        />
                        Paket Soal
                    </Link>
                </Button>
                <Button
                    v-if="canViewExams"
                    as-child
                    size="sm"
                    class="h-9 bg-emerald-700 text-xs font-medium text-white shadow-xs hover:bg-emerald-800 dark:bg-emerald-600 dark:hover:bg-emerald-500"
                >
                    <Link :href="examsIndex().url">
                        <ClipboardCheck class="mr-1.5 size-3.5" />
                        Kelola Ujian
                    </Link>
                </Button>
            </div>
        </div>

        <!-- CBT Metric Stat Cards -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <!-- Paket & Bank Soal -->
            <div
                class="group relative rounded-xl border border-border/80 bg-card p-5 shadow-xs transition hover:border-emerald-500/50 hover:shadow-sm"
            >
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-medium text-muted-foreground">
                            Paket & Bank Soal
                        </p>
                        <h3
                            class="mt-2 font-mono text-2xl font-bold tracking-tight text-foreground"
                        >
                            {{ stats.total_question_packages }}
                        </h3>
                    </div>
                    <div
                        class="flex size-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400"
                    >
                        <FileQuestion class="size-4" />
                    </div>
                </div>
                <div
                    class="mt-4 flex items-center justify-between border-t border-border/40 pt-3 text-[11px]"
                >
                    <span class="text-muted-foreground">
                        {{ stats.total_questions }} butir soal tersedia
                    </span>
                    <Link
                        v-if="canViewPackages"
                        :href="packagesIndex().url"
                        class="flex items-center gap-0.5 font-medium text-emerald-700 hover:text-emerald-800 dark:text-emerald-400"
                    >
                        Kelola <ArrowRight class="size-3" />
                    </Link>
                </div>
            </div>

            <!-- Ujian CBT -->
            <div
                class="group relative rounded-xl border border-border/80 bg-card p-5 shadow-xs transition hover:border-emerald-500/50 hover:shadow-sm"
            >
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-medium text-muted-foreground">
                            Jadwal Ujian
                        </p>
                        <h3
                            class="mt-2 font-mono text-2xl font-bold tracking-tight text-foreground"
                        >
                            {{ stats.total_exams }}
                        </h3>
                    </div>
                    <div
                        class="flex size-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400"
                    >
                        <ClipboardCheck class="size-4" />
                    </div>
                </div>
                <div
                    class="mt-4 flex items-center justify-between border-t border-border/40 pt-3 text-[11px]"
                >
                    <span class="text-muted-foreground">
                        {{ stats.active_exams }} sedang berlangsung •
                        {{ stats.published_exams }} terbit
                    </span>
                    <Link
                        v-if="canViewExams"
                        :href="examsIndex().url"
                        class="flex items-center gap-0.5 font-medium text-emerald-700 hover:text-emerald-800 dark:text-emerald-400"
                    >
                        Atur <ArrowRight class="size-3" />
                    </Link>
                </div>
            </div>

            <!-- Peserta Ujian -->
            <div
                class="group relative rounded-xl border border-border/80 bg-card p-5 shadow-xs transition hover:border-emerald-500/50 hover:shadow-sm"
            >
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-medium text-muted-foreground">
                            Peserta Ujian
                        </p>
                        <h3
                            class="mt-2 font-mono text-2xl font-bold tracking-tight text-foreground"
                        >
                            {{ stats.total_participants }}
                        </h3>
                    </div>
                    <div
                        class="flex size-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400"
                    >
                        <Users class="size-4" />
                    </div>
                </div>
                <div
                    class="mt-4 flex items-center justify-between border-t border-border/40 pt-3 text-[11px]"
                >
                    <span class="text-muted-foreground">
                        {{ stats.active_participants }} aktif •
                        {{ stats.total_users }} total akun
                    </span>
                    <Link
                        v-if="canViewUsers"
                        :href="usersIndex().url"
                        class="flex items-center gap-0.5 font-medium text-emerald-700 hover:text-emerald-800 dark:text-emerald-400"
                    >
                        Pengguna <ArrowRight class="size-3" />
                    </Link>
                </div>
            </div>

            <!-- Sesi & Hasil Ujian -->
            <div
                class="group relative rounded-xl border border-border/80 bg-card p-5 shadow-xs transition hover:border-emerald-500/50 hover:shadow-sm"
            >
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-medium text-muted-foreground">
                            Percobaan & Rata-rata
                        </p>
                        <div class="mt-2 flex items-baseline gap-2">
                            <h3
                                class="font-mono text-2xl font-bold tracking-tight text-foreground"
                            >
                                {{ stats.completed_attempts }}
                            </h3>
                            <span
                                class="text-xs font-medium text-muted-foreground"
                            >
                                selesai
                            </span>
                        </div>
                    </div>
                    <div
                        class="flex size-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400"
                    >
                        <BarChart3 class="size-4" />
                    </div>
                </div>
                <div
                    class="mt-4 flex items-center justify-between border-t border-border/40 pt-3 text-[11px]"
                >
                    <span class="text-muted-foreground">
                        {{ stats.in_progress_attempts }} aktif • rata-rata
                        {{ averageScoreDisplay }}
                    </span>
                    <Link
                        v-if="canViewExams"
                        :href="examResultsIndex().url"
                        class="flex items-center gap-0.5 font-medium text-emerald-700 hover:text-emerald-800 dark:text-emerald-400"
                    >
                        Hasil <ArrowRight class="size-3" />
                    </Link>
                </div>
            </div>
        </div>

        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Left 2 Columns: Exams & Participant Attempts -->
            <div class="space-y-6 lg:col-span-2">
                <!-- Daftar Ujian Terbaru -->
                <div
                    class="rounded-xl border border-border/80 bg-card p-5 shadow-xs"
                >
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-semibold text-foreground">
                                Jadwal & Status Ujian Terbaru
                            </h2>
                            <p class="text-xs text-muted-foreground">
                                Ringkasan ujian CBT beserta paket soal, peserta
                                terdaftar, dan sesi pengerjaan.
                            </p>
                        </div>
                        <Button
                            v-if="canViewExams"
                            as-child
                            variant="ghost"
                            size="sm"
                            class="h-8 shrink-0 text-xs font-medium text-emerald-700 hover:text-emerald-800 dark:text-emerald-400"
                        >
                            <Link :href="examsIndex().url">
                                Semua Ujian
                                <ArrowUpRight class="ml-1 size-3.5" />
                            </Link>
                        </Button>
                    </div>

                    <div v-if="recentExams.length > 0" class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead
                                class="border-b border-border/60 text-[10px] font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                <tr>
                                    <th class="pb-2.5 font-medium">Ujian</th>
                                    <th class="pb-2.5 font-medium">Periode</th>
                                    <th class="pb-2.5 font-medium">Status</th>
                                    <th class="pb-2.5 text-right font-medium">
                                        Peserta / Sesi
                                    </th>
                                    <th class="pb-2.5 text-right font-medium">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border/40">
                                <tr
                                    v-for="exam in recentExams"
                                    :key="exam.id"
                                    class="transition-colors hover:bg-muted/30"
                                >
                                    <td class="py-3 pr-3">
                                        <div
                                            class="font-medium text-foreground"
                                        >
                                            {{ exam.title }}
                                        </div>
                                        <div
                                            class="mt-0.5 text-[11px] text-muted-foreground"
                                        >
                                            {{
                                                exam.question_package ??
                                                'Tanpa paket soal'
                                            }}
                                            • {{ exam.duration_minutes }} mnt
                                        </div>
                                    </td>
                                    <td
                                        class="py-3 pr-3 font-mono text-[11px] text-muted-foreground"
                                    >
                                        <div>
                                            {{ formatDateTime(exam.starts_at) }}
                                        </div>
                                        <div class="text-[10px] opacity-80">
                                            s/d
                                            {{ formatDateTime(exam.ends_at) }}
                                        </div>
                                    </td>
                                    <td class="py-3 pr-3">
                                        <Badge
                                            variant="outline"
                                            class="py-0 text-[10px] font-medium"
                                            :class="examStatusClasses(exam)"
                                        >
                                            {{ examStatusLabel(exam) }}
                                        </Badge>
                                    </td>
                                    <td
                                        class="py-3 pr-3 text-right font-mono text-[11px] text-muted-foreground"
                                    >
                                        {{ exam.participants_count }} /
                                        {{ exam.attempts_count }}
                                    </td>
                                    <td class="py-3 text-right">
                                        <div
                                            v-if="canViewExams"
                                            class="flex items-center justify-end gap-1"
                                        >
                                            <Button
                                                as-child
                                                variant="ghost"
                                                size="sm"
                                                class="h-7 px-2 text-[11px]"
                                            >
                                                <Link
                                                    :href="
                                                        examShow(exam.id).url
                                                    "
                                                >
                                                    Detail
                                                </Link>
                                            </Button>
                                            <Button
                                                as-child
                                                variant="ghost"
                                                size="sm"
                                                class="h-7 px-2 text-[11px] text-emerald-700 hover:text-emerald-800 dark:text-emerald-400"
                                            >
                                                <Link
                                                    :href="
                                                        examResultsShow(exam.id)
                                                            .url
                                                    "
                                                >
                                                    Hasil
                                                </Link>
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div
                        v-else
                        class="flex flex-col items-center justify-center rounded-lg border border-dashed border-border/70 py-8 text-center"
                    >
                        <ClipboardCheck
                            class="mb-2 size-7 text-muted-foreground/60"
                        />
                        <p class="text-xs font-medium text-foreground">
                            Belum ada jadwal ujian yang dibuat
                        </p>
                        <p class="mt-1 text-[11px] text-muted-foreground">
                            Buat paket soal lalu jadwalkan ujian pertama untuk
                            peserta.
                        </p>
                        <Button
                            v-if="canViewExams"
                            as-child
                            size="sm"
                            variant="outline"
                            class="mt-3 h-8 text-xs"
                        >
                            <Link :href="examsIndex().url">Buat Ujian</Link>
                        </Button>
                    </div>
                </div>

                <!-- Sesi Pengerjaan Peserta Terbaru -->
                <div
                    class="rounded-xl border border-border/80 bg-card p-5 shadow-xs"
                >
                    <div class="mb-4 flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-semibold text-foreground">
                                Aktivitas Pengerjaan Peserta
                            </h2>
                            <p class="text-xs text-muted-foreground">
                                Pantauan sesi ujian yang sedang berlangsung atau
                                baru saja dikumpulkan.
                            </p>
                        </div>
                        <Button
                            v-if="canViewExams"
                            as-child
                            variant="ghost"
                            size="sm"
                            class="h-8 shrink-0 text-xs font-medium text-emerald-700 hover:text-emerald-800 dark:text-emerald-400"
                        >
                            <Link :href="examResultsIndex().url">
                                Rekap Hasil
                                <ArrowUpRight class="ml-1 size-3.5" />
                            </Link>
                        </Button>
                    </div>

                    <div
                        v-if="recentAttempts.length > 0"
                        class="overflow-x-auto"
                    >
                        <table class="w-full text-left text-xs">
                            <thead
                                class="border-b border-border/60 text-[10px] font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                <tr>
                                    <th class="pb-2.5 font-medium">Peserta</th>
                                    <th class="pb-2.5 font-medium">Ujian</th>
                                    <th class="pb-2.5 font-medium">Status</th>
                                    <th class="pb-2.5 text-right font-medium">
                                        Nilai
                                    </th>
                                    <th class="pb-2.5 text-right font-medium">
                                        Waktu
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border/40">
                                <tr
                                    v-for="attempt in recentAttempts"
                                    :key="attempt.id"
                                    class="transition-colors hover:bg-muted/30"
                                >
                                    <td class="py-2.5 pr-3">
                                        <div class="flex items-center gap-2.5">
                                            <div
                                                class="flex size-7 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300"
                                            >
                                                {{
                                                    getInitials(
                                                        attempt.participant_name,
                                                    )
                                                }}
                                            </div>
                                            <div class="min-w-0">
                                                <div
                                                    class="truncate font-medium text-foreground"
                                                >
                                                    {{
                                                        attempt.participant_name
                                                    }}
                                                </div>
                                                <div
                                                    class="truncate font-mono text-[11px] text-muted-foreground"
                                                >
                                                    {{
                                                        attempt.participant_email
                                                    }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-2.5 pr-3">
                                        <Link
                                            v-if="canViewExams"
                                            :href="
                                                examResultsShow(attempt.exam_id)
                                                    .url
                                            "
                                            class="font-medium text-foreground hover:text-emerald-700 hover:underline dark:hover:text-emerald-400"
                                        >
                                            {{ attempt.exam_title }}
                                        </Link>
                                        <span
                                            v-else
                                            class="font-medium text-foreground"
                                        >
                                            {{ attempt.exam_title }}
                                        </span>
                                        <div
                                            class="text-[11px] text-muted-foreground"
                                        >
                                            Percobaan #{{
                                                attempt.attempt_number
                                            }}
                                        </div>
                                    </td>
                                    <td class="py-2.5 pr-3">
                                        <Badge
                                            variant="outline"
                                            class="py-0 text-[10px] font-medium"
                                            :class="
                                                attemptStatusClasses(
                                                    attempt.status,
                                                )
                                            "
                                        >
                                            {{
                                                attemptStatusLabel(
                                                    attempt.status,
                                                )
                                            }}
                                        </Badge>
                                    </td>
                                    <td
                                        class="py-2.5 pr-3 text-right font-mono font-semibold text-foreground"
                                    >
                                        {{
                                            attempt.score !== null
                                                ? attempt.score
                                                : '-'
                                        }}
                                    </td>
                                    <td
                                        class="py-2.5 text-right font-mono text-[11px] text-muted-foreground"
                                    >
                                        {{
                                            formatTimeAgo(
                                                attempt.submitted_at ??
                                                    attempt.started_at,
                                            )
                                        }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div
                        v-else
                        class="py-6 text-center text-xs text-muted-foreground italic"
                    >
                        Belum ada peserta yang memulai atau menyelesaikan ujian.
                    </div>
                </div>
            </div>

            <!-- Right 1 Column: Status Overview, Packages, Activity & Shortcuts -->
            <div class="space-y-6">
                <!-- Ringkasan Status Ujian -->
                <div
                    class="rounded-xl border border-border/80 bg-card p-5 shadow-xs"
                >
                    <div class="mb-3 flex items-center gap-2">
                        <Clock
                            class="size-4 text-emerald-700 dark:text-emerald-400"
                        />
                        <h2 class="text-sm font-semibold text-foreground">
                            Ringkasan Status Ujian
                        </h2>
                    </div>

                    <div class="space-y-2.5 text-xs">
                        <div
                            class="flex items-center justify-between rounded-lg border border-border/50 bg-muted/40 p-2.5"
                        >
                            <div class="flex items-center gap-2">
                                <span
                                    class="size-2 rounded-full bg-emerald-500"
                                />
                                <span class="font-medium text-foreground">
                                    Sedang Berlangsung
                                </span>
                            </div>
                            <span
                                class="font-mono font-semibold text-emerald-700 dark:text-emerald-400"
                            >
                                {{ stats.active_exams }}
                            </span>
                        </div>

                        <div
                            class="flex items-center justify-between rounded-lg border border-border/50 bg-muted/40 p-2.5"
                        >
                            <div class="flex items-center gap-2">
                                <span class="size-2 rounded-full bg-sky-500" />
                                <span class="font-medium text-foreground">
                                    Terbit (Published)
                                </span>
                            </div>
                            <span
                                class="font-mono font-semibold text-foreground"
                            >
                                {{ stats.published_exams }}
                            </span>
                        </div>

                        <div
                            class="flex items-center justify-between rounded-lg border border-border/50 bg-muted/40 p-2.5"
                        >
                            <div class="flex items-center gap-2">
                                <span
                                    class="size-2 rounded-full bg-amber-500"
                                />
                                <span class="font-medium text-foreground">
                                    Draft
                                </span>
                            </div>
                            <span
                                class="font-mono font-semibold text-foreground"
                            >
                                {{ stats.draft_exams }}
                            </span>
                        </div>

                        <div
                            class="flex items-center justify-between rounded-lg border border-border/50 bg-muted/40 p-2.5"
                        >
                            <div class="flex items-center gap-2">
                                <span class="size-2 rounded-full bg-zinc-400" />
                                <span class="font-medium text-foreground">
                                    Ditutup
                                </span>
                            </div>
                            <span
                                class="font-mono font-semibold text-foreground"
                            >
                                {{ stats.closed_exams }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Paket Soal Terbaru -->
                <div
                    class="rounded-xl border border-border/80 bg-card p-5 shadow-xs"
                >
                    <div class="mb-3 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <Layers
                                class="size-4 text-emerald-700 dark:text-emerald-400"
                            />
                            <h2 class="text-sm font-semibold text-foreground">
                                Paket Soal Terbaru
                            </h2>
                        </div>
                        <Button
                            v-if="canViewPackages"
                            as-child
                            variant="ghost"
                            size="sm"
                            class="h-7 px-1.5 text-xs text-muted-foreground hover:text-foreground"
                        >
                            <Link :href="packagesIndex().url">Semua</Link>
                        </Button>
                    </div>

                    <div
                        v-if="questionPackagesSummary.length > 0"
                        class="space-y-2"
                    >
                        <div
                            v-for="pkg in questionPackagesSummary"
                            :key="pkg.id"
                            class="flex items-center justify-between rounded-lg border border-border/60 p-2.5 transition-colors hover:bg-muted/40"
                        >
                            <div class="min-w-0 pr-2">
                                <Link
                                    v-if="canViewPackages"
                                    :href="packageShow(pkg.id).url"
                                    class="block truncate text-xs font-medium text-foreground hover:text-emerald-700 hover:underline dark:hover:text-emerald-400"
                                >
                                    {{ pkg.name }}
                                </Link>
                                <span
                                    v-else
                                    class="block truncate text-xs font-medium text-foreground"
                                >
                                    {{ pkg.name }}
                                </span>
                                <span class="text-[11px] text-muted-foreground">
                                    {{ pkg.questions_count }} soal •
                                    {{ pkg.exams_count }} ujian
                                </span>
                            </div>
                            <CheckCircle2
                                v-if="pkg.questions_count > 0"
                                class="size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400"
                            />
                        </div>
                    </div>
                    <div
                        v-else
                        class="py-5 text-center text-xs text-muted-foreground italic"
                    >
                        Belum ada paket soal yang dibuat.
                    </div>
                </div>

                <!-- Activity Audit Trail Card -->
                <div
                    class="rounded-xl border border-border/80 bg-card p-5 shadow-xs"
                >
                    <div class="mb-4 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <ActivityIcon
                                class="size-4 text-emerald-700 dark:text-emerald-400"
                            />
                            <h2 class="text-sm font-semibold text-foreground">
                                Log Aktivitas Terkini
                            </h2>
                        </div>
                        <Button
                            v-if="canViewActivities"
                            as-child
                            variant="ghost"
                            size="sm"
                            class="h-7 px-1.5 text-xs text-muted-foreground hover:text-foreground"
                        >
                            <Link :href="activitiesIndex().url">Semua</Link>
                        </Button>
                    </div>

                    <div
                        v-if="recentActivities && recentActivities.length > 0"
                        class="space-y-3"
                    >
                        <div
                            v-for="activity in recentActivities"
                            :key="activity.id"
                            class="flex items-start gap-2.5 border-l-2 border-emerald-600/40 py-1 pl-3 text-xs transition-colors hover:border-emerald-600"
                        >
                            <div class="min-w-0 flex-1">
                                <p
                                    class="text-xs leading-snug font-medium text-foreground"
                                >
                                    {{ activity.description }}
                                </p>
                                <div
                                    class="mt-1 flex items-center gap-2 text-[11px] text-muted-foreground"
                                >
                                    <span class="truncate">{{
                                        activity.causer?.name ?? 'Sistem'
                                    }}</span>
                                    <span>•</span>
                                    <span class="font-mono">{{
                                        formatTimeAgo(activity.created_at)
                                    }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div
                        v-else
                        class="py-6 text-center text-xs text-muted-foreground italic"
                    >
                        Belum ada aktivitas audit log yang tercatat.
                    </div>
                </div>

                <!-- Quick Action Shortcuts -->
                <div
                    class="rounded-xl border border-border/80 bg-card p-5 shadow-xs"
                >
                    <h2 class="mb-3 text-sm font-semibold text-foreground">
                        Pintasan Fitur
                    </h2>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <Button
                            v-if="canViewPackages"
                            as-child
                            variant="outline"
                            class="h-9 justify-start border-border/60 text-xs"
                        >
                            <Link :href="packagesIndex().url">
                                <FileQuestion
                                    class="mr-1.5 size-3.5 text-emerald-700 dark:text-emerald-400"
                                />
                                Paket Soal
                            </Link>
                        </Button>
                        <Button
                            v-if="canViewExams"
                            as-child
                            variant="outline"
                            class="h-9 justify-start border-border/60 text-xs"
                        >
                            <Link :href="examsIndex().url">
                                <ClipboardCheck
                                    class="mr-1.5 size-3.5 text-emerald-700 dark:text-emerald-400"
                                />
                                Jadwal Ujian
                            </Link>
                        </Button>
                        <Button
                            v-if="canViewExams"
                            as-child
                            variant="outline"
                            class="h-9 justify-start border-border/60 text-xs"
                        >
                            <Link :href="examResultsIndex().url">
                                <BarChart3
                                    class="mr-1.5 size-3.5 text-emerald-700 dark:text-emerald-400"
                                />
                                Hasil Ujian
                            </Link>
                        </Button>
                        <Button
                            v-if="canViewUsers"
                            as-child
                            variant="outline"
                            class="h-9 justify-start border-border/60 text-xs"
                        >
                            <Link :href="usersIndex().url">
                                <Users
                                    class="mr-1.5 size-3.5 text-emerald-700 dark:text-emerald-400"
                                />
                                Pengguna
                            </Link>
                        </Button>
                        <Button
                            v-if="canViewRoles"
                            as-child
                            variant="outline"
                            class="h-9 justify-start border-border/60 text-xs"
                        >
                            <Link :href="rolesIndex().url">
                                <Shield
                                    class="mr-1.5 size-3.5 text-emerald-700 dark:text-emerald-400"
                                />
                                Role & Akses
                            </Link>
                        </Button>
                        <Button
                            v-if="canViewActivities"
                            as-child
                            variant="outline"
                            class="h-9 justify-start border-border/60 text-xs"
                        >
                            <Link :href="activitiesIndex().url">
                                <History
                                    class="mr-1.5 size-3.5 text-emerald-700 dark:text-emerald-400"
                                />
                                Log Aktivitas
                            </Link>
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
