<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, ClipboardCheck } from '@lucide/vue';
import { index as participantExamsIndex } from '@/actions/App/Http/Controllers/ParticipantExamController';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';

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

defineProps<{
    assignedExamsCount: number;
}>();
</script>

<template>
    <Head title="Dashboard Peserta" />

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <section
            class="rounded-2xl border border-primary/15 bg-gradient-to-br from-card to-primary/5 p-6 shadow-sm sm:p-8"
        >
            <div
                class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex items-start gap-4">
                    <div class="rounded-xl bg-primary/10 p-3 text-primary">
                        <ClipboardCheck class="size-6" />
                    </div>
                    <div>
                        <p
                            class="text-sm font-semibold tracking-wide text-primary uppercase"
                        >
                            Portal Ujian CBT
                        </p>
                        <h1 class="mt-1 text-2xl font-bold tracking-tight">
                            Dashboard Peserta
                        </h1>
                        <p class="mt-2 max-w-2xl text-sm text-muted-foreground">
                            Lihat ujian yang ditugaskan kepada Anda, periksa
                            jadwalnya, dan lanjutkan pengerjaan saat ujian
                            tersedia.
                        </p>
                    </div>
                </div>

                <Button as-child class="shrink-0">
                    <Link :href="participantExamsIndex().url">
                        Lihat Ujian Saya
                        <ArrowRight class="ml-2 size-4" />
                    </Link>
                </Button>
            </div>
        </section>

        <div class="grid gap-4 lg:grid-cols-2">
            <section
                class="rounded-xl border border-border bg-card p-5 shadow-sm"
            >
                <p class="text-sm font-medium text-muted-foreground">
                    Ujian Ditugaskan
                </p>
                <p class="mt-2 text-3xl font-bold tracking-tight">
                    {{ assignedExamsCount }}
                </p>
                <p class="mt-2 text-sm text-muted-foreground">
                    ujian telah ditugaskan ke akun Anda.
                </p>
            </section>

            <section
                class="rounded-xl border border-border bg-card p-5 shadow-sm"
            >
                <h2 class="font-semibold">Sebelum mengerjakan</h2>
                <ul
                    class="mt-3 list-inside list-disc space-y-2 text-sm text-muted-foreground"
                >
                    <li>Periksa jadwal dan instruksi setiap ujian.</li>
                    <li>Pastikan koneksi internet stabil selama ujian.</li>
                    <li>
                        Jika pengerjaan terputus, buka kembali ujian untuk
                        melanjutkan percobaan.
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
