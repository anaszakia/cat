<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { BookOpen, Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import {
    destroy,
    index,
    show as showQuestionPackage,
    store,
    update,
} from '@/actions/App/Http/Controllers/QuestionPackageController';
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

interface PackageItem {
    id: number;
    name: string;
    description: string | null;
    questions_count: number;
    exams_count: number;
}

interface PaginatedPackages {
    data: PackageItem[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

const props = defineProps<{
    packages: PaginatedPackages;
    filters: { search: string | null };
}>();

const searchQuery = ref(props.filters.search ?? '');
const isModalOpen = ref(false);
const editingPackage = ref<PackageItem | null>(null);
const isDeleteModalOpen = ref(false);
const packageToDelete = ref<PackageItem | null>(null);

const form = useForm({
    name: '',
    description: '',
});
const deleteForm = useForm({});

function search(): void {
    router.get(
        index({ query: { search: searchQuery.value || undefined } }).url,
        {},
        {
            preserveState: true,
            replace: true,
        },
    );
}

function openCreate(): void {
    editingPackage.value = null;
    form.reset();
    form.clearErrors();
    isModalOpen.value = true;
}

function openEdit(questionPackage: PackageItem): void {
    editingPackage.value = questionPackage;
    form.clearErrors();
    form.name = questionPackage.name;
    form.description = questionPackage.description ?? '';
    isModalOpen.value = true;
}

function submit(): void {
    const options = {
        onSuccess: () => {
            isModalOpen.value = false;
            toast.success(
                editingPackage.value
                    ? 'Paket soal diperbarui.'
                    : 'Paket soal dibuat.',
            );
        },
        onError: () =>
            toast.error('Paket soal gagal disimpan. Periksa kembali form.'),
    };

    if (editingPackage.value) {
        form.put(
            update({ questionPackage: editingPackage.value.id }).url,
            options,
        );
        return;
    }

    form.post(store().url, options);
}

function confirmDelete(questionPackage: PackageItem): void {
    packageToDelete.value = questionPackage;
    isDeleteModalOpen.value = true;
}

function handleDelete(): void {
    if (!packageToDelete.value) {
        return;
    }

    deleteForm.delete(
        destroy({ questionPackage: packageToDelete.value.id }).url,
        {
            onSuccess: () => {
                isDeleteModalOpen.value = false;
                packageToDelete.value = null;
                toast.success('Paket soal dihapus.');
            },
            onError: () => toast.error('Paket soal tidak dapat dihapus.'),
        },
    );
}
</script>

<template>
    <Head title="Paket Soal" />

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <div
            class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Paket Soal</h1>
                <p class="text-sm text-muted-foreground">
                    Susun kumpulan soal pilihan ganda untuk ujian.
                </p>
            </div>
            <Button class="w-fit" @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                Buat Paket Soal
            </Button>
        </div>

        <div class="flex items-center justify-between gap-4">
            <div class="relative w-full max-w-sm">
                <Search
                    class="absolute top-2.5 left-2.5 h-4 w-4 text-muted-foreground"
                />
                <Input
                    v-model="searchQuery"
                    type="search"
                    placeholder="Cari nama paket..."
                    class="pl-9"
                    @keyup.enter="search"
                />
            </div>
            <span class="text-xs text-muted-foreground"
                >Total: {{ packages.total }} paket</span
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
                            <th class="px-6 py-3.5">Nama Paket</th>
                            <th class="px-6 py-3.5">Soal</th>
                            <th class="px-6 py-3.5">Ujian</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-sidebar-border">
                        <tr
                            v-for="questionPackage in packages.data"
                            :key="questionPackage.id"
                            class="hover:bg-muted/30"
                        >
                            <td class="px-6 py-4">
                                <Link
                                    :href="
                                        showQuestionPackage({
                                            questionPackage: questionPackage.id,
                                        }).url
                                    "
                                    class="flex items-center gap-2 font-medium hover:underline"
                                >
                                    <BookOpen
                                        class="h-4 w-4 text-muted-foreground"
                                    />
                                    {{ questionPackage.name }}
                                </Link>
                                <p
                                    v-if="questionPackage.description"
                                    class="mt-1 max-w-xl truncate text-xs text-muted-foreground"
                                >
                                    {{ questionPackage.description }}
                                </p>
                            </td>
                            <td class="px-6 py-4">
                                <Badge variant="secondary">{{
                                    questionPackage.questions_count
                                }}</Badge>
                            </td>
                            <td class="px-6 py-4">
                                <Badge variant="outline">{{
                                    questionPackage.exams_count
                                }}</Badge>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex justify-end gap-1">
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        @click="openEdit(questionPackage)"
                                    >
                                        <Pencil class="h-4 w-4" />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        class="text-destructive hover:bg-destructive/10 hover:text-destructive"
                                        @click="confirmDelete(questionPackage)"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                        <tr v-if="packages.data.length === 0">
                            <td
                                colspan="4"
                                class="px-6 py-8 text-center text-muted-foreground"
                            >
                                Belum ada paket soal.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div
                v-if="packages.last_page > 1"
                class="flex items-center justify-between border-t border-sidebar-border px-6 py-3 text-xs"
            >
                <span
                    >Halaman {{ packages.current_page }} dari
                    {{ packages.last_page }}</span
                >
                <div class="flex gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="!packages.prev_page_url"
                        @click="router.get(packages.prev_page_url!)"
                    >
                        Sebelumnya
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="!packages.next_page_url"
                        @click="router.get(packages.next_page_url!)"
                    >
                        Selanjutnya
                    </Button>
                </div>
            </div>
        </div>

        <Dialog :open="isModalOpen" @update:open="isModalOpen = $event">
            <DialogContent class="max-w-[calc(100%-2rem)] sm:max-w-[480px]">
                <DialogHeader>
                    <DialogTitle>{{
                        editingPackage ? 'Edit Paket Soal' : 'Buat Paket Soal'
                    }}</DialogTitle>
                    <DialogDescription
                        >Isi nama dan keterangan paket soal.</DialogDescription
                    >
                </DialogHeader>
                <form class="space-y-4" @submit.prevent="submit">
                    <div class="space-y-2">
                        <Label for="package-name">Nama Paket</Label>
                        <Input
                            id="package-name"
                            v-model="form.name"
                            required
                            maxlength="255"
                        />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="space-y-2">
                        <Label for="package-description">Keterangan</Label>
                        <textarea
                            id="package-description"
                            v-model="form.description"
                            rows="3"
                            class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <InputError :message="form.errors.description" />
                    </div>
                    <DialogFooter>
                        <DialogClose as-child
                            ><Button type="button" variant="outline"
                                >Batal</Button
                            ></DialogClose
                        >
                        <Button type="submit" :disabled="form.processing">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <ConfirmDeleteModal
            :open="isDeleteModalOpen"
            :title="`Hapus paket '${packageToDelete?.name}'?`"
            message="Paket yang sudah digunakan oleh ujian tidak dapat dihapus."
            :loading="deleteForm.processing"
            @update:open="isDeleteModalOpen = $event"
            @confirm="handleDelete"
        />
    </div>
</template>
