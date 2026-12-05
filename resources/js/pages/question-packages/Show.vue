<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Download, Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import {
    destroy as destroyQuestion,
    downloadTemplate,
    importExcel as importQuestions,
    store as storeQuestion,
    update as updateQuestion,
} from '@/actions/App/Http/Controllers/QuestionController';
import { index as questionPackagesIndex } from '@/actions/App/Http/Controllers/QuestionPackageController';
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue';
import InputError from '@/components/InputError.vue';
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

interface QuestionOption {
    id: number;
    content: string;
    is_correct: boolean;
}

interface QuestionItem {
    id: number;
    no_soal: number | null;
    kode_bab: string | null;
    level_kognitif: string | null;
    content: string;
    points: string;
    pembahasan: string | null;
    options: QuestionOption[];
}

interface QuestionFormOption {
    content: string;
    is_correct: boolean;
}

const props = defineProps<{
    package: {
        id: number;
        name: string;
        description: string | null;
        questions: QuestionItem[];
    };
}>();

const isQuestionModalOpen = ref(false);
const isImportModalOpen = ref(false);
const editingQuestion = ref<QuestionItem | null>(null);
const isDeleteModalOpen = ref(false);
const questionToDelete = ref<QuestionItem | null>(null);
const importFileInput = ref<HTMLInputElement | null>(null);
const form = useForm({
    content: '',
    points: 1,
    options: [
        { content: '', is_correct: true },
        { content: '', is_correct: false },
        { content: '', is_correct: false },
        { content: '', is_correct: false },
    ] as QuestionFormOption[],
});
const deleteForm = useForm({});
const importForm = useForm({
    file: null as File | null,
});

function openImport(): void {
    importForm.reset();
    importForm.clearErrors();
    if (importFileInput.value) {
        importFileInput.value.value = '';
    }

    isImportModalOpen.value = true;
}

function selectImportFile(event: Event): void {
    const input = event.target;
    if (!(input instanceof HTMLInputElement)) {
        return;
    }

    importForm.file = input.files?.[0] ?? null;
    importForm.clearErrors('file');
}

function importWorkbook(): void {
    if (!importForm.file) {
        return;
    }

    importForm.post(
        importQuestions({ questionPackage: props.package.id }).url,
        {
            forceFormData: true,
            onSuccess: () => {
                isImportModalOpen.value = false;
                toast.success('Soal dari Excel berhasil diimpor.');
            },
            onError: () => toast.error('Impor gagal. Periksa file Excel.'),
            onFinish: () => {
                importForm.reset();
                if (importFileInput.value) {
                    importFileInput.value.value = '';
                }
            },
        },
    );
}

function openCreate(): void {
    editingQuestion.value = null;
    form.reset();
    form.clearErrors();
    form.options = [
        { content: '', is_correct: true },
        { content: '', is_correct: false },
        { content: '', is_correct: false },
        { content: '', is_correct: false },
    ];
    isQuestionModalOpen.value = true;
}

function openEdit(question: QuestionItem): void {
    editingQuestion.value = question;
    form.clearErrors();
    form.content = question.content;
    form.points = Number(question.points);
    form.options = question.options.map((option) => ({
        content: option.content,
        is_correct: option.is_correct,
    }));
    isQuestionModalOpen.value = true;
}

function setCorrectOption(selectedIndex: number): void {
    form.options.forEach((option, index) => {
        option.is_correct = index === selectedIndex;
    });
}

function addOption(): void {
    if (form.options.length < 8) {
        form.options.push({ content: '', is_correct: false });
    }
}

function removeOption(index: number): void {
    if (form.options.length <= 2) {
        return;
    }

    const [removedOption] = form.options.splice(index, 1);
    if (removedOption?.is_correct) {
        form.options[0].is_correct = true;
    }
}

function submitQuestion(): void {
    const options = {
        onSuccess: () => {
            isQuestionModalOpen.value = false;
            toast.success(
                editingQuestion.value
                    ? 'Soal diperbarui.'
                    : 'Soal ditambahkan.',
            );
        },
        onError: () =>
            toast.error('Soal gagal disimpan. Periksa kembali form.'),
    };

    if (editingQuestion.value) {
        form.put(
            updateQuestion({
                questionPackage: props.package.id,
                question: editingQuestion.value.id,
            }).url,
            options,
        );
        return;
    }

    form.post(
        storeQuestion({ questionPackage: props.package.id }).url,
        options,
    );
}

function confirmDelete(question: QuestionItem): void {
    questionToDelete.value = question;
    isDeleteModalOpen.value = true;
}

function handleDelete(): void {
    if (!questionToDelete.value) {
        return;
    }

    deleteForm.delete(
        destroyQuestion({
            questionPackage: props.package.id,
            question: questionToDelete.value.id,
        }).url,
        {
            onSuccess: () => {
                isDeleteModalOpen.value = false;
                questionToDelete.value = null;
                toast.success('Soal dihapus dari paket.');
            },
            onError: () => toast.error('Soal gagal dihapus.'),
        },
    );
}
</script>

<template>
    <Head :title="`Paket Soal: ${package.name}`" />

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <div>
            <Link
                :href="questionPackagesIndex().url"
                class="mb-3 inline-flex items-center gap-2 text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft class="h-4 w-4" />
                Kembali ke paket soal
            </Link>
            <div
                class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between"
            >
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        {{ package.name }}
                    </h1>
                    <p
                        v-if="package.description"
                        class="mt-1 text-sm text-muted-foreground"
                    >
                        {{ package.description }}
                    </p>
                    <p class="mt-2 text-sm text-muted-foreground">
                        {{ package.questions.length }} soal
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button variant="outline" as-child class="w-fit">
                        <a :href="downloadTemplate().url" download>
                            <Download class="mr-2 h-4 w-4" />
                            Download Template
                        </a>
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        class="w-fit"
                        @click="openImport"
                    >
                        Import Excel
                    </Button>
                    <Button class="w-fit" @click="openCreate">
                        <Plus class="mr-2 h-4 w-4" />
                        Tambah Soal
                    </Button>
                </div>
            </div>
        </div>

        <div v-if="package.questions.length" class="flex flex-col gap-4">
            <article
                v-for="(question, questionIndex) in package.questions"
                :key="question.id"
                class="rounded-xl border border-sidebar-border bg-card p-5 shadow-sm"
            >
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-medium text-muted-foreground">
                            Soal {{ question.no_soal ?? questionIndex + 1 }} ·
                            Bobot
                            {{ question.points }}
                        </p>
                        <p
                            v-if="question.kode_bab || question.level_kognitif"
                            class="mt-1 text-xs text-muted-foreground"
                        >
                            {{ question.kode_bab }}
                            <span
                                v-if="
                                    question.kode_bab && question.level_kognitif
                                "
                                >·</span
                            >
                            {{ question.level_kognitif }}
                        </p>
                        <h2 class="mt-2 font-medium whitespace-pre-wrap">
                            {{ question.content }}
                        </h2>
                    </div>
                    <div class="flex shrink-0 gap-1">
                        <Button
                            variant="ghost"
                            size="sm"
                            aria-label="Edit soal"
                            @click="openEdit(question)"
                        >
                            <Pencil class="h-4 w-4" />
                        </Button>
                        <Button
                            variant="ghost"
                            size="sm"
                            aria-label="Hapus soal"
                            class="text-destructive hover:bg-destructive/10 hover:text-destructive"
                            @click="confirmDelete(question)"
                        >
                            <Trash2 class="h-4 w-4" />
                        </Button>
                    </div>
                </div>
                <ol class="mt-4 flex flex-col gap-2">
                    <li
                        v-for="(option, optionIndex) in question.options"
                        :key="option.id"
                        class="flex items-center gap-2 rounded-md border px-3 py-2 text-sm"
                        :class="
                            option.is_correct
                                ? 'border-emerald-500/40 bg-emerald-500/5'
                                : 'border-sidebar-border'
                        "
                    >
                        <span class="font-semibold"
                            >{{ String.fromCharCode(65 + optionIndex) }}.</span
                        >
                        <span>{{ option.content }}</span>
                        <span
                            v-if="option.is_correct"
                            class="ml-auto text-xs font-medium text-emerald-700 dark:text-emerald-300"
                            >Jawaban benar</span
                        >
                    </li>
                </ol>
                <p
                    v-if="question.pembahasan"
                    class="mt-4 border-t border-sidebar-border pt-3 text-sm whitespace-pre-wrap text-muted-foreground"
                >
                    <span class="font-medium text-foreground">Pembahasan:</span>
                    {{ question.pembahasan }}
                </p>
            </article>
        </div>
        <div
            v-else
            class="rounded-xl border border-dashed border-sidebar-border p-10 text-center text-sm text-muted-foreground"
        >
            Paket belum memiliki soal. Tambahkan minimal satu soal sebelum
            menerbitkan ujian.
        </div>

        <Dialog
            :open="isQuestionModalOpen"
            @update:open="isQuestionModalOpen = $event"
        >
            <DialogContent
                class="max-h-[90vh] max-w-[calc(100%-2rem)] overflow-y-auto sm:max-w-2xl"
            >
                <DialogHeader>
                    <DialogTitle>{{
                        editingQuestion ? 'Edit Soal' : 'Tambah Soal'
                    }}</DialogTitle>
                    <DialogDescription
                        >Soal pilihan ganda harus memiliki dua sampai delapan
                        pilihan dan satu jawaban benar.</DialogDescription
                    >
                </DialogHeader>
                <form
                    class="flex flex-col gap-4"
                    @submit.prevent="submitQuestion"
                >
                    <div class="space-y-2">
                        <Label for="question-content">Pertanyaan</Label>
                        <textarea
                            id="question-content"
                            v-model="form.content"
                            rows="4"
                            required
                            class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <InputError :message="form.errors.content" />
                    </div>
                    <div class="max-w-40 space-y-2">
                        <Label for="question-points">Bobot nilai</Label>
                        <Input
                            id="question-points"
                            v-model.number="form.points"
                            type="number"
                            min="0.01"
                            step="0.01"
                            required
                        />
                        <InputError :message="form.errors.points" />
                    </div>
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <Label>Pilihan jawaban</Label>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                :disabled="form.options.length >= 8"
                                @click="addOption"
                            >
                                <Plus class="mr-1 h-4 w-4" />
                                Tambah pilihan
                            </Button>
                        </div>
                        <InputError :message="form.errors.options" />
                        <div
                            v-for="(option, index) in form.options"
                            :key="index"
                            class="flex items-start gap-2"
                        >
                            <input
                                type="radio"
                                name="correct-option"
                                :checked="option.is_correct"
                                :aria-label="`Jadikan pilihan ${index + 1} sebagai jawaban benar`"
                                class="mt-3 size-4 accent-emerald-600"
                                @change="setCorrectOption(index)"
                            />
                            <div class="flex-1 space-y-1">
                                <Input
                                    v-model="option.content"
                                    :placeholder="`Pilihan ${String.fromCharCode(65 + index)}`"
                                    required
                                />
                                <InputError
                                    :message="
                                        form.errors[`options.${index}.content`]
                                    "
                                />
                            </div>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                :disabled="form.options.length <= 2"
                                @click="removeOption(index)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>
                    </div>
                    <DialogFooter>
                        <DialogClose as-child
                            ><Button type="button" variant="outline"
                                >Batal</Button
                            ></DialogClose
                        >
                        <Button type="submit" :disabled="form.processing">
                            {{
                                form.processing ? 'Menyimpan...' : 'Simpan soal'
                            }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <Dialog
            :open="isImportModalOpen"
            @update:open="isImportModalOpen = $event"
        >
            <DialogContent class="max-w-[calc(100%-2rem)] sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Import Soal dari Excel</DialogTitle>
                    <DialogDescription>
                        Pilih file .xlsx dengan sheet
                        <strong>IMPORT_LENGKAP_DB</strong>. Soal baru akan
                        ditambahkan; nomor soal yang sudah ada di paket akan
                        ditolak. Maksimal ukuran file 10 MB.
                    </DialogDescription>
                </DialogHeader>
                <div class="flex flex-col gap-3">
                    <Label for="question-workbook">File Excel</Label>
                    <input
                        id="question-workbook"
                        ref="importFileInput"
                        type="file"
                        accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                        class="h-9 w-full min-w-0 rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none file:inline-flex file:border-0 file:bg-transparent file:text-sm file:font-medium file:text-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        @change="selectImportFile"
                    />
                    <InputError :message="importForm.errors.file" />
                    <div v-if="importForm.progress" class="flex flex-col gap-1">
                        <progress
                            class="w-full"
                            :value="importForm.progress.percentage"
                            max="100"
                        />
                        <span class="text-xs text-muted-foreground">
                            Mengunggah {{ importForm.progress.percentage }}%
                        </span>
                    </div>
                </div>
                <DialogFooter>
                    <DialogClose as-child>
                        <Button type="button" variant="outline"> Batal </Button>
                    </DialogClose>
                    <Button
                        type="button"
                        :disabled="!importForm.file || importForm.processing"
                        @click="importWorkbook"
                    >
                        {{
                            importForm.processing
                                ? 'Mengimpor...'
                                : 'Import Soal'
                        }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <ConfirmDeleteModal
            :open="isDeleteModalOpen"
            :title="`Hapus soal ini?`"
            message="Soal akan dihapus dari paket. Riwayat percobaan yang sudah berjalan tetap menggunakan snapshot."
            :loading="deleteForm.processing"
            @update:open="isDeleteModalOpen = $event"
            @confirm="handleDelete"
        />
    </div>
</template>
