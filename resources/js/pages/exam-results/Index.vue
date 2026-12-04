<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, ClipboardCheck } from '@lucide/vue';
import {
    index as examResultsIndex,
    show as examResultsShow,
} from '@/actions/App/Http/Controllers/ExamResultController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import PaginationControls from '@/components/PaginationControls.vue';
import { dashboard } from '@/routes';
import type { PaginatedCollection } from '@/types/pagination';

interface ExamResultSummary {
    id: number;
    title: string;
    question_package: { id: number; name: string } | null;
    starts_at: string;
    ends_at: string;
    status: 'draft' | 'published' | 'closed';
    participants_count: number;
    attempts_count: number;
}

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

defineProps<{
    exams: PaginatedCollection<ExamResultSummary>;
}>();

function formatDate(value: string): string {
    return new Date(value).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

function statusLabel(status: ExamResultSummary['status']): string {
    return status === 'published'
        ? 'Terbit'
        : status === 'closed'
          ? 'Ditutup'
          : 'Draft';
}
</script>

<template>
    <Head title="Hasil Ujian" />

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Hasil Ujian</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Pilih ujian untuk melihat hasil dan riwayat percobaan peserta.
            </p>
        </div>

        <section
            class="overflow-hidden rounded-xl border border-sidebar-border bg-card shadow-sm"
        >
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-muted/40 text-muted-foreground">
                        <tr>
                            <th class="px-5 py-3">Ujian</th>
                            <th class="px-5 py-3">Periode</th>
                            <th class="px-5 py-3">Peserta</th>
                            <th class="px-5 py-3">Percobaan</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sidebar-border">
                        <tr
                            v-for="exam in exams.data"
                            :key="exam.id"
                            class="align-top"
                        >
                            <td class="px-5 py-4">
                                <div class="flex items-start gap-3">
                                    <div
                                        class="rounded-lg bg-primary/10 p-2 text-primary"
                                    >
                                        <ClipboardCheck class="size-4" />
                                    </div>
                                    <div>
                                        <p class="font-medium">
                                            {{ exam.title }}
                                        </p>
                                        <p
                                            class="mt-1 text-xs text-muted-foreground"
                                        >
                                            {{
                                                exam.question_package?.name ??
                                                'Paket soal tidak tersedia'
                                            }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-xs">
                                <div>{{ formatDate(exam.starts_at) }}</div>
                                <div class="mt-1 text-muted-foreground">
                                    s.d. {{ formatDate(exam.ends_at) }}
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                {{ exam.participants_count }}
                            </td>
                            <td class="px-5 py-4">{{ exam.attempts_count }}</td>
                            <td class="px-5 py-4">
                                <Badge
                                    :variant="
                                        exam.status === 'published'
                                            ? 'default'
                                            : 'secondary'
                                    "
                                >
                                    {{ statusLabel(exam.status) }}
                                </Badge>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <Button as-child size="sm" variant="outline">
                                    <Link
                                        :href="
                                            examResultsShow({
                                                exam: exam.id,
                                            }).url
                                        "
                                    >
                                        Detail Hasil
                                        <ArrowRight class="ml-2 size-4" />
                                    </Link>
                                </Button>
                            </td>
                        </tr>
                        <tr v-if="exams.data.length === 0">
                            <td
                                colspan="6"
                                class="px-5 py-10 text-center text-muted-foreground"
                            >
                                Belum ada ujian.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <PaginationControls :pagination="exams" />
        </section>
    </div>
</template>
