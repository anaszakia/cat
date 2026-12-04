<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import {
    addParticipants as addExamParticipants,
    index as examsIndex,
} from '@/actions/App/Http/Controllers/ExamController';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import InputError from '@/components/InputError.vue';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

interface AvailableParticipant {
    id: number;
    name: string;
    email: string;
}

interface AttemptItem {
    id: number;
    attempt_number: number;
    status: string;
    score: string | null;
    started_at: string | null;
    submitted_at: string | null;
}

interface ParticipantItem {
    id: number;
    name: string;
    email: string;
    attempts: AttemptItem[];
}

const props = defineProps<{
    exam: {
        id: number;
        title: string;
        instructions: string | null;
        question_package: { id: number; name: string } | null;
        starts_at: string;
        ends_at: string;
        duration_minutes: number;
        max_attempts: number;
        status: string;
        participants: ParticipantItem[];
    };
    availableParticipants: AvailableParticipant[];
}>();

const isAddParticipantsOpen = ref(false);
const addParticipantsForm = useForm({
    participants: [] as number[],
});

function openAddParticipants(): void {
    addParticipantsForm.reset();
    addParticipantsForm.clearErrors();
    isAddParticipantsOpen.value = true;
}

function addParticipants(): void {
    addParticipantsForm.post(addExamParticipants({ exam: props.exam.id }).url, {
        onSuccess: () => {
            isAddParticipantsOpen.value = false;
            addParticipantsForm.reset();
            toast.success('Peserta berhasil ditambahkan.');
        },
        onError: () => toast.error('Peserta gagal ditambahkan.'),
    });
}

function formatDate(value: string | null): string {
    if (!value) {
        return '-';
    }

    return new Date(value).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}
</script>

<template>
    <Head :title="`Hasil: ${exam.title}`" />

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <div>
            <Link
                :href="examsIndex().url"
                class="inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft class="h-4 w-4" />
                Kembali ke pengaturan ujian
            </Link>
            <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        {{ exam.title }}
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Paket: {{ exam.question_package?.name ?? '-' }}
                    </p>
                </div>
                <Badge
                    :variant="
                        exam.status === 'published' ? 'default' : 'secondary'
                    "
                >
                    {{
                        exam.status === 'published'
                            ? 'Terbit'
                            : exam.status === 'closed'
                              ? 'Ditutup'
                              : 'Draft'
                    }}
                </Badge>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-sidebar-border bg-card p-4">
                <p class="text-xs text-muted-foreground">Periode</p>
                <p class="mt-1 text-sm">
                    {{ formatDate(exam.starts_at) }} –
                    {{ formatDate(exam.ends_at) }}
                </p>
            </div>
            <div class="rounded-xl border border-sidebar-border bg-card p-4">
                <p class="text-xs text-muted-foreground">Durasi</p>
                <p class="mt-1 text-sm">
                    {{ exam.duration_minutes }} menit · maksimal
                    {{ exam.max_attempts }} percobaan
                </p>
            </div>
            <div class="rounded-xl border border-sidebar-border bg-card p-4">
                <p class="text-xs text-muted-foreground">Peserta ditugaskan</p>
                <p class="mt-1 text-sm">{{ exam.participants.length }}</p>
            </div>
        </div>

        <section
            class="overflow-hidden rounded-xl border border-sidebar-border bg-card shadow-sm"
        >
            <div
                class="flex flex-col gap-3 border-b border-sidebar-border px-5 py-4 sm:flex-row sm:items-start sm:justify-between"
            >
                <div>
                    <h2 class="font-semibold">Status dan Hasil Peserta</h2>
                    <p class="text-sm text-muted-foreground">
                        Riwayat percobaan tetap tersimpan meskipun penugasan
                        peserta berubah.
                    </p>
                </div>
                <div class="flex flex-col gap-2 sm:items-end">
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="availableParticipants.length === 0"
                        @click="openAddParticipants"
                    >
                        Tambah Peserta
                    </Button>
                    <p
                        v-if="availableParticipants.length === 0"
                        class="text-xs text-muted-foreground"
                    >
                        Semua peserta aktif sudah ditugaskan.
                    </p>
                </div>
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
                            v-for="participant in exam.participants"
                            :key="participant.id"
                        >
                            <tr v-if="participant.attempts.length === 0">
                                <td class="px-5 py-4">
                                    <div class="font-medium">
                                        {{ participant.name }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ participant.email }}
                                    </div>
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
                                    <div class="font-medium">
                                        {{ participant.name }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ participant.email }}
                                    </div>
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
                                        {{
                                            attempt.status === 'in_progress'
                                                ? 'Sedang dikerjakan'
                                                : attempt.status === 'expired'
                                                  ? 'Waktu habis'
                                                  : 'Dikumpulkan'
                                        }}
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
                        <tr v-if="exam.participants.length === 0">
                            <td
                                colspan="6"
                                class="px-5 py-8 text-center text-muted-foreground"
                            >
                                Belum ada peserta yang ditugaskan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <div>
            <Link :href="examsIndex().url"
                ><Button variant="outline">Kembali</Button></Link
            >
        </div>

        <Dialog
            :open="isAddParticipantsOpen"
            @update:open="isAddParticipantsOpen = $event"
        >
            <DialogContent class="max-w-[calc(100%-2rem)] sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Tambah Peserta Ujian</DialogTitle>
                    <DialogDescription>
                        Pilih peserta aktif dengan role Peserta. Peserta yang
                        sudah ditugaskan tidak akan dihapus.
                    </DialogDescription>
                </DialogHeader>
                <form
                    class="flex flex-col gap-4"
                    @submit.prevent="addParticipants"
                >
                    <InputError
                        :message="addParticipantsForm.errors.participants"
                    />
                    <div
                        class="max-h-64 overflow-y-auto rounded-md border border-sidebar-border p-3"
                    >
                        <label
                            v-for="participant in availableParticipants"
                            :key="participant.id"
                            class="flex items-center gap-2 py-1.5 text-sm"
                        >
                            <input
                                v-model="addParticipantsForm.participants"
                                type="checkbox"
                                :value="participant.id"
                                class="size-4 accent-primary"
                            />
                            <span>{{ participant.name }}</span>
                            <span class="text-xs text-muted-foreground">
                                {{ participant.email }}
                            </span>
                        </label>
                        <p
                            v-if="availableParticipants.length === 0"
                            class="text-sm text-muted-foreground"
                        >
                            Semua peserta aktif sudah ditugaskan ke ujian ini.
                        </p>
                    </div>
                    <DialogFooter>
                        <DialogClose as-child>
                            <Button type="button" variant="outline">
                                Batal
                            </Button>
                        </DialogClose>
                        <Button
                            type="submit"
                            :disabled="
                                addParticipantsForm.processing ||
                                addParticipantsForm.participants.length === 0
                            "
                        >
                            {{
                                addParticipantsForm.processing
                                    ? 'Menambahkan...'
                                    : 'Tambah Peserta'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
