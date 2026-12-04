<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ClipboardCheck, Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import {
    destroy,
    index,
    show as showExam,
    store,
    update,
} from '@/actions/App/Http/Controllers/ExamController';
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface Participant {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
}

interface ExamItem {
    id: number;
    title: string;
    instructions: string | null;
    question_package: { id: number; name: string };
    starts_at: string;
    ends_at: string;
    duration_minutes: number;
    max_attempts: number;
    shuffle_questions: boolean;
    shuffle_options: boolean;
    results_visible: boolean;
    status: 'draft' | 'published' | 'closed';
    participants_count: number;
    attempts_count: number;
    participants: { id: number }[];
}

interface PaginatedExams {
    data: ExamItem[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

const props = defineProps<{
    exams: PaginatedExams;
    packages: { id: number; name: string; questions_count: number }[];
    participants: Participant[];
}>();

const isModalOpen = ref(false);
const editingExam = ref<ExamItem | null>(null);
const examToDelete = ref<ExamItem | null>(null);
const isDeleteModalOpen = ref(false);
const deleteForm = useForm({});

function localDateTime(value: Date): string {
    const pad = (part: number) => part.toString().padStart(2, '0');
    return `${value.getFullYear()}-${pad(value.getMonth() + 1)}-${pad(value.getDate())}T${pad(value.getHours())}:${pad(value.getMinutes())}`;
}

function toLocalDateTime(value: string): string {
    return localDateTime(new Date(value));
}

const startsAtDefault = new Date(Date.now() + 60 * 60 * 1000);
startsAtDefault.setMinutes(0, 0, 0);
const endsAtDefault = new Date(startsAtDefault.getTime() + 2 * 60 * 60 * 1000);

const form = useForm({
    question_package_id: null as number | null,
    title: '',
    instructions: '',
    starts_at: localDateTime(startsAtDefault),
    ends_at: localDateTime(endsAtDefault),
    duration_minutes: 60,
    max_attempts: 1,
    shuffle_questions: false,
    shuffle_options: false,
    results_visible: false,
    status: 'draft' as 'draft' | 'published' | 'closed',
    participants: [] as number[],
});

function openCreate(): void {
    editingExam.value = null;
    form.reset();
    form.clearErrors();
    form.question_package_id = props.packages[0]?.id ?? null;
    form.starts_at = localDateTime(startsAtDefault);
    form.ends_at = localDateTime(endsAtDefault);
    form.participants = [];
    isModalOpen.value = true;
}

function openEdit(exam: ExamItem): void {
    editingExam.value = exam;
    form.clearErrors();
    form.question_package_id = exam.question_package.id;
    form.title = exam.title;
    form.instructions = exam.instructions ?? '';
    form.starts_at = toLocalDateTime(exam.starts_at);
    form.ends_at = toLocalDateTime(exam.ends_at);
    form.duration_minutes = exam.duration_minutes;
    form.max_attempts = exam.max_attempts;
    form.shuffle_questions = exam.shuffle_questions;
    form.shuffle_options = exam.shuffle_options;
    form.results_visible = exam.results_visible;
    form.status = exam.status;
    form.participants = exam.participants.map((participant) => participant.id);
    isModalOpen.value = true;
}

function submit(): void {
    const options = {
        onSuccess: () => {
            isModalOpen.value = false;
            toast.success(
                editingExam.value ? 'Ujian diperbarui.' : 'Ujian dibuat.',
            );
        },
        onError: () =>
            toast.error('Ujian gagal disimpan. Periksa kembali pengaturan.'),
    };

    if (editingExam.value) {
        form.put(update({ exam: editingExam.value.id }).url, options);
        return;
    }

    form.post(store().url, options);
}

function confirmDelete(exam: ExamItem): void {
    examToDelete.value = exam;
    isDeleteModalOpen.value = true;
}

function handleDelete(): void {
    if (!examToDelete.value) {
        return;
    }

    deleteForm.delete(destroy({ exam: examToDelete.value.id }).url, {
        onSuccess: () => {
            isDeleteModalOpen.value = false;
            examToDelete.value = null;
            toast.success('Ujian dihapus.');
        },
        onError: () =>
            toast.error('Ujian yang memiliki percobaan tidak dapat dihapus.'),
    });
}

function formatDate(value: string): string {
    return new Date(value).toLocaleString('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}
</script>

<template>
    <Head title="Pengaturan Ujian" />

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Pengaturan Ujian
                </h1>
                <p class="text-sm text-muted-foreground">
                    Atur jadwal, durasi, paket soal, dan peserta ujian.
                </p>
            </div>
            <Button
                class="w-fit"
                :disabled="packages.length === 0 || participants.length === 0"
                @click="openCreate"
            >
                <Plus class="mr-2 h-4 w-4" />
                Buat Ujian
            </Button>
        </div>

        <div
            v-if="packages.length === 0 || participants.length === 0"
            class="rounded-lg border border-amber-500/30 bg-amber-500/5 p-4 text-sm"
        >
            <span v-if="packages.length === 0"
                >Buat paket soal terlebih dahulu.</span
            >
            <span v-if="participants.length === 0">
                Tambahkan pengguna dengan role Peserta yang aktif sebelum
                membuat ujian.</span
            >
        </div>

        <div
            class="overflow-hidden rounded-xl border border-sidebar-border bg-card shadow-sm"
        >
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead
                        class="border-b border-sidebar-border bg-muted/40 text-muted-foreground"
                    >
                        <tr>
                            <th class="px-6 py-3.5">Ujian</th>
                            <th class="px-6 py-3.5">Jadwal</th>
                            <th class="px-6 py-3.5">Durasi</th>
                            <th class="px-6 py-3.5">Peserta</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sidebar-border">
                        <tr
                            v-for="exam in exams.data"
                            :key="exam.id"
                            class="hover:bg-muted/30"
                        >
                            <td class="px-6 py-4">
                                <Link
                                    :href="showExam({ exam: exam.id }).url"
                                    class="flex items-center gap-2 font-medium hover:underline"
                                >
                                    <ClipboardCheck
                                        class="h-4 w-4 text-muted-foreground"
                                    />
                                    {{ exam.title }}
                                </Link>
                                <p class="mt-1 text-xs text-muted-foreground">
                                    {{ exam.question_package?.name }}
                                </p>
                            </td>
                            <td class="px-6 py-4 text-xs text-muted-foreground">
                                <div>{{ formatDate(exam.starts_at) }}</div>
                                <div>s.d. {{ formatDate(exam.ends_at) }}</div>
                            </td>
                            <td class="px-6 py-4">
                                {{ exam.duration_minutes }} menit
                            </td>
                            <td class="px-6 py-4">
                                {{ exam.participants_count }}
                            </td>
                            <td class="px-6 py-4">
                                <Badge
                                    :variant="
                                        exam.status === 'published'
                                            ? 'default'
                                            : 'secondary'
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
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex justify-end gap-1">
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        aria-label="Edit ujian"
                                        @click="openEdit(exam)"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        aria-label="Hapus ujian"
                                        :disabled="exam.attempts_count > 0"
                                        class="text-destructive hover:bg-destructive/10 hover:text-destructive"
                                        @click="confirmDelete(exam)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="exams.data.length === 0">
                            <td
                                colspan="6"
                                class="px-6 py-8 text-center text-muted-foreground"
                            >
                                Belum ada ujian.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div
                v-if="exams.last_page > 1"
                class="flex items-center justify-between border-t border-sidebar-border px-6 py-3 text-xs"
            >
                <span
                    >Halaman {{ exams.current_page }} dari
                    {{ exams.last_page }}</span
                >
                <div class="flex gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="!exams.prev_page_url"
                        @click="router.get(exams.prev_page_url!)"
                        >Sebelumnya</Button
                    >
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="!exams.next_page_url"
                        @click="router.get(exams.next_page_url!)"
                        >Selanjutnya</Button
                    >
                </div>
            </div>
        </div>

        <Dialog :open="isModalOpen" @update:open="isModalOpen = $event">
            <DialogContent
                class="max-h-[90vh] max-w-[calc(100%-2rem)] overflow-y-auto sm:max-w-2xl"
            >
                <DialogHeader>
                    <DialogTitle>{{
                        editingExam ? 'Edit Ujian' : 'Buat Ujian'
                    }}</DialogTitle>
                    <DialogDescription
                        >Isi jadwal dan aturan ujian. Peserta yang dipilih akan
                        mendapat akses untuk mengerjakannya.</DialogDescription
                    >
                </DialogHeader>
                <form class="flex flex-col gap-4" @submit.prevent="submit">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-2 sm:col-span-2">
                            <Label for="exam-title">Nama Ujian</Label>
                            <Input
                                id="exam-title"
                                v-model="form.title"
                                required
                                maxlength="255"
                            />
                            <InputError :message="form.errors.title" />
                        </div>
                        <div class="space-y-2 sm:col-span-2">
                            <Label for="exam-instructions">Instruksi</Label>
                            <textarea
                                id="exam-instructions"
                                v-model="form.instructions"
                                rows="2"
                                class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            />
                            <InputError :message="form.errors.instructions" />
                        </div>
                        <div class="space-y-2 sm:col-span-2">
                            <Label for="exam-package">Paket Soal</Label>
                            <select
                                id="exam-package"
                                v-model.number="form.question_package_id"
                                required
                                class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option :value="null" disabled>
                                    Pilih paket soal
                                </option>
                                <option
                                    v-for="questionPackage in packages"
                                    :key="questionPackage.id"
                                    :value="questionPackage.id"
                                >
                                    {{ questionPackage.name }} ({{
                                        questionPackage.questions_count
                                    }}
                                    soal)
                                </option>
                            </select>
                            <InputError
                                :message="form.errors.question_package_id"
                            />
                        </div>
                        <div class="space-y-2">
                            <Label for="exam-starts-at">Mulai</Label>
                            <Input
                                id="exam-starts-at"
                                v-model="form.starts_at"
                                type="datetime-local"
                                required
                            />
                            <InputError :message="form.errors.starts_at" />
                        </div>
                        <div class="space-y-2">
                            <Label for="exam-ends-at">Berakhir</Label>
                            <Input
                                id="exam-ends-at"
                                v-model="form.ends_at"
                                type="datetime-local"
                                required
                            />
                            <InputError :message="form.errors.ends_at" />
                        </div>
                        <div class="space-y-2">
                            <Label for="exam-duration">Durasi (menit)</Label>
                            <Input
                                id="exam-duration"
                                v-model.number="form.duration_minutes"
                                type="number"
                                min="1"
                                max="600"
                                required
                            />
                            <InputError
                                :message="form.errors.duration_minutes"
                            />
                        </div>
                        <div class="space-y-2">
                            <Label for="exam-attempts"
                                >Maksimal percobaan</Label
                            >
                            <Input
                                id="exam-attempts"
                                v-model.number="form.max_attempts"
                                type="number"
                                min="1"
                                max="10"
                                required
                            />
                            <InputError :message="form.errors.max_attempts" />
                        </div>
                        <div class="space-y-2">
                            <Label for="exam-status">Status</Label>
                            <select
                                id="exam-status"
                                v-model="form.status"
                                class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="draft">Draft</option>
                                <option value="published">Terbit</option>
                                <option value="closed">Ditutup</option>
                            </select>
                            <InputError :message="form.errors.status" />
                        </div>
                    </div>

                    <fieldset class="space-y-2">
                        <legend class="text-sm font-medium">
                            Aturan ujian
                        </legend>
                        <label class="flex items-center gap-2 text-sm">
                            <input
                                v-model="form.shuffle_questions"
                                type="checkbox"
                                class="size-4 accent-primary"
                            />
                            Acak urutan soal
                        </label>
                        <label class="flex items-center gap-2 text-sm">
                            <input
                                v-model="form.shuffle_options"
                                type="checkbox"
                                class="size-4 accent-primary"
                            />
                            Acak urutan pilihan jawaban
                        </label>
                        <label class="flex items-center gap-2 text-sm">
                            <input
                                v-model="form.results_visible"
                                type="checkbox"
                                class="size-4 accent-primary"
                            />
                            Peserta boleh melihat nilai setelah ujian selesai
                        </label>
                    </fieldset>

                    <fieldset class="space-y-2">
                        <legend class="text-sm font-medium">
                            Peserta yang ditugaskan
                        </legend>
                        <InputError :message="form.errors.participants" />
                        <div
                            class="max-h-48 overflow-y-auto rounded-md border border-sidebar-border p-3"
                        >
                            <label
                                v-for="participant in participants"
                                :key="participant.id"
                                class="flex items-center gap-2 py-1.5 text-sm"
                            >
                                <input
                                    v-model="form.participants"
                                    type="checkbox"
                                    :value="participant.id"
                                    class="size-4 accent-primary"
                                />
                                <span>{{ participant.name }}</span>
                                <span class="text-xs text-muted-foreground">{{
                                    participant.email
                                }}</span>
                            </label>
                            <p
                                v-if="participants.length === 0"
                                class="text-sm text-muted-foreground"
                            >
                                Belum ada peserta aktif dengan role Peserta.
                            </p>
                        </div>
                    </fieldset>

                    <DialogFooter>
                        <DialogClose as-child
                            ><Button type="button" variant="outline"
                                >Batal</Button
                            ></DialogClose
                        >
                        <Button
                            type="submit"
                            :disabled="
                                form.processing ||
                                participants.length === 0 ||
                                packages.length === 0
                            "
                        >
                            {{
                                form.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan ujian'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDeleteModal
            :open="isDeleteModalOpen"
            :title="`Hapus ujian '${examToDelete?.title}'?`"
            message="Ujian yang sudah memiliki percobaan tidak dapat dihapus; ubah statusnya menjadi ditutup."
            :loading="deleteForm.processing"
            @update:open="isDeleteModalOpen = $event"
            @confirm="handleDelete"
        />
    </div>
</template>
