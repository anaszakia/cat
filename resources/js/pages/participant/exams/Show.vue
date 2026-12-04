<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ClipboardCheck } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import {
    index as participantExamsIndex,
    start as startParticipantExam,
} from '@/actions/App/Http/Controllers/ParticipantExamController';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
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

const props = defineProps<{
    exam: {
        id: number;
        title: string;
        instructions: string | null;
        question_package: string | null;
        starts_at: string;
        ends_at: string;
        duration_minutes: number;
        max_attempts: number;
        attempts_used: number;
        status: string;
        can_start: boolean;
        results_visible: boolean;
        latest_score: string | null;
    };
}>();

const form = useForm<{ exam?: string }>({});
const isConfirmationOpen = ref(false);

function confirmStart(): void {
    if (!props.exam.can_start || form.processing) {
        return;
    }

    form.post(startParticipantExam({ exam: props.exam.id }).url, {
        onSuccess: () => (isConfirmationOpen.value = false),
        onError: () =>
            toast.error(form.errors.exam ?? 'Ujian tidak dapat dimulai.'),
    });
}

function formatDate(value: string): string {
    return new Date(value).toLocaleString('id-ID', {
        dateStyle: 'long',
        timeStyle: 'short',
    });
}
</script>

<template>
    <Head :title="exam.title" />

    <div class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6 p-6">
        <Link
            :href="participantExamsIndex().url"
            class="inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
        >
            <ArrowLeft class="h-4 w-4" />
            Kembali ke ujian saya
        </Link>

        <section
            class="rounded-xl border border-sidebar-border bg-card p-6 shadow-sm sm:p-8"
        >
            <div class="flex items-start gap-4">
                <div class="rounded-lg bg-primary/10 p-3 text-primary">
                    <ClipboardCheck class="h-6 w-6" />
                </div>
                <div class="flex-1">
                    <Badge
                        class="mb-3"
                        :variant="exam.can_start ? 'default' : 'secondary'"
                        >{{ exam.status.replaceAll('_', ' ') }}</Badge
                    >
                    <h1 class="text-2xl font-bold">{{ exam.title }}</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ exam.question_package }}
                    </p>
                </div>
            </div>

            <div
                class="mt-6 grid gap-4 rounded-lg bg-muted/40 p-4 text-sm sm:grid-cols-2"
            >
                <div>
                    <p class="text-xs text-muted-foreground">Jadwal ujian</p>
                    <p class="mt-1">
                        {{ formatDate(exam.starts_at) }} –
                        {{ formatDate(exam.ends_at) }}
                    </p>
                </div>
                <div>
                    <p class="text-xs text-muted-foreground">
                        Durasi pengerjaan
                    </p>
                    <p class="mt-1">{{ exam.duration_minutes }} menit</p>
                </div>
                <div>
                    <p class="text-xs text-muted-foreground">
                        Percobaan digunakan
                    </p>
                    <p class="mt-1">
                        {{ exam.attempts_used }} dari {{ exam.max_attempts }}
                    </p>
                </div>
                <div v-if="exam.latest_score !== null">
                    <p class="text-xs text-muted-foreground">Nilai terakhir</p>
                    <p class="mt-1 font-semibold">{{ exam.latest_score }}</p>
                </div>
            </div>

            <div v-if="exam.instructions" class="mt-6">
                <h2 class="font-semibold">Instruksi</h2>
                <p
                    class="mt-2 text-sm whitespace-pre-wrap text-muted-foreground"
                >
                    {{ exam.instructions }}
                </p>
            </div>

            <ul
                class="mt-6 list-inside list-disc space-y-2 text-sm text-muted-foreground"
            >
                <li>
                    Waktu dihitung sejak Anda memulai ujian dan menggunakan
                    waktu server.
                </li>
                <li>Jawaban tersimpan saat Anda memilih opsi.</li>
                <li>Ujian akan ditutup otomatis ketika waktu habis.</li>
            </ul>

            <div class="mt-6 flex flex-col gap-3">
                <InputError :message="form.errors.exam" />
                <Button
                    class="w-fit"
                    :disabled="!exam.can_start || form.processing"
                    @click="isConfirmationOpen = true"
                >
                    {{ form.processing ? 'Membuka ujian...' : 'Mulai Ujian' }}
                </Button>
            </div>
        </section>
    </div>

    <Dialog v-model:open="isConfirmationOpen">
        <DialogContent class="sm:max-w-md">
            <DialogHeader>
                <DialogTitle>Konfirmasi Mulai Ujian</DialogTitle>
                <DialogDescription>
                    Setelah dimulai, waktu pengerjaan
                    {{ exam.duration_minutes }} menit akan langsung berjalan dan
                    tidak dapat dijeda. Apakah Anda yakin siap memulai?
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <DialogClose as-child>
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="form.processing"
                    >
                        Belum, kembali
                    </Button>
                </DialogClose>
                <Button
                    type="button"
                    :disabled="form.processing"
                    @click="confirmStart"
                >
                    {{
                        form.processing ? 'Memulai ujian...' : 'Ya, Mulai Ujian'
                    }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
