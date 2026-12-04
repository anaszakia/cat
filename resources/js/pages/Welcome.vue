<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    BookOpenCheck,
    CheckCircle2,
    ClipboardList,
    Clock,
    KeyRound,
    LogIn,
    ShieldCheck,
    UserPlus,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard, home, login, register } from '@/routes';

const page = usePage();
const appName = computed(() => (page.props.name as string) || 'Sistem CAT');
const currentYear = new Date().getFullYear();

const steps = [
    {
        icon: KeyRound,
        title: 'Masuk dengan Akun Peserta',
        description:
            'Gunakan email dan kata sandi terdaftar atau daftar akun baru terlebih dahulu.',
    },
    {
        icon: ClipboardList,
        title: 'Pilih Jadwal Ujian Aktif',
        description:
            'Akses daftar ujian yang telah ditugaskan sesuai waktu dan ketentuan pengerjaan.',
    },
    {
        icon: CheckCircle2,
        title: 'Kerjakan & Kirim Jawaban',
        description:
            'Jawaban tersimpan otomatis selama sesi berlangsung hingga waktu ujian selesai.',
    },
];

const features = [
    {
        icon: BookOpenCheck,
        title: 'Bank & Paket Soal Terstruktur',
        description:
            'Pengelolaan paket soal terpusat dengan dukungan pengacakan soal dan pilihan jawaban.',
    },
    {
        icon: Clock,
        title: 'Timer & Simpan Otomatis',
        description:
            'Durasi ujian terukur otomatis dengan penyimpanan jawaban berkala agar progres tetap aman.',
    },
    {
        icon: ShieldCheck,
        title: 'Akses Aman & Terkontrol',
        description:
            'Pemisahan hak akses admin dan peserta, dilengkapi dukungan autentikasi aman.',
    },
];
</script>

<template>
    <div
        class="relative flex min-h-svh flex-col bg-background text-foreground selection:bg-emerald-600/15 selection:text-emerald-900 dark:selection:text-emerald-200"
    >
        <Head title="Selamat Datang — Sistem CAT" />

        <!-- Subtle background accent -->
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-[32rem] bg-gradient-to-b from-emerald-50/80 via-background to-background dark:from-emerald-950/25"
        />

        <!-- Header -->
        <header
            class="sticky top-0 z-20 border-b border-border/60 bg-background/85 backdrop-blur-md"
        >
            <div
                class="mx-auto flex h-16 w-full max-w-6xl items-center justify-between px-4 sm:px-6 lg:px-8"
            >
                <Link
                    :href="home()"
                    class="flex items-center gap-3 transition-opacity hover:opacity-90"
                >
                    <span
                        class="flex size-9 items-center justify-center rounded-lg bg-emerald-700 text-white shadow-xs dark:bg-emerald-600"
                    >
                        <AppLogoIcon class="size-5" />
                    </span>
                    <div class="flex flex-col">
                        <span
                            class="text-sm leading-tight font-semibold tracking-tight"
                        >
                            {{ appName }}
                        </span>
                        <span class="text-[11px] text-muted-foreground">
                            Computer-Assisted Test
                        </span>
                    </div>
                </Link>

                <nav class="flex items-center gap-2 sm:gap-3">
                    <ThemeToggle />

                    <Button
                        v-if="$page.props.auth.user"
                        as-child
                        class="bg-emerald-700 text-white hover:bg-emerald-800 dark:bg-emerald-600 dark:hover:bg-emerald-500"
                    >
                        <Link :href="dashboard()" prefetch>
                            Dashboard
                            <ArrowRight class="size-4" />
                        </Link>
                    </Button>

                    <template v-else>
                        <Button variant="ghost" as-child>
                            <Link :href="login()" prefetch> Login </Link>
                        </Button>
                        <Button
                            as-child
                            class="bg-emerald-700 text-white hover:bg-emerald-800 dark:bg-emerald-600 dark:hover:bg-emerald-500"
                        >
                            <Link :href="register()" prefetch> Register </Link>
                        </Button>
                    </template>
                </nav>
            </div>
        </header>

        <!-- Main Content -->
        <main class="flex flex-1 flex-col justify-center">
            <section
                class="mx-auto w-full max-w-6xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 lg:py-20"
            >
                <div class="grid items-center gap-10 lg:grid-cols-12 lg:gap-12">
                    <!-- Left Hero -->
                    <div class="flex flex-col items-start lg:col-span-7">
                        <Badge
                            variant="secondary"
                            class="mb-5 gap-2 border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-950/60 dark:text-emerald-200"
                        >
                            <span
                                class="size-2 rounded-full bg-emerald-600 dark:bg-emerald-400"
                            />
                            Portal Ujian Berbasis Komputer
                        </Badge>

                        <h1
                            class="text-3xl font-bold tracking-tight text-foreground sm:text-4xl lg:text-5xl lg:leading-[1.15]"
                        >
                            Selamat Datang di Sistem
                            <span
                                class="text-emerald-700 dark:text-emerald-400"
                            >
                                CAT
                            </span>
                        </h1>

                        <p
                            class="mt-4 max-w-xl text-base leading-relaxed text-muted-foreground sm:text-lg"
                        >
                            Platform Computer-Assisted Test untuk pelaksanaan
                            ujian yang tertib, cepat, dan terukur — mulai dari
                            persiapan paket soal, pengerjaan soal berbasis
                            waktu, hingga rekap nilai otomatis.
                        </p>

                        <!-- Action Buttons -->
                        <div class="mt-8 flex flex-wrap items-center gap-3">
                            <Button
                                v-if="$page.props.auth.user"
                                size="lg"
                                as-child
                                class="bg-emerald-700 text-white hover:bg-emerald-800 dark:bg-emerald-600 dark:hover:bg-emerald-500"
                            >
                                <Link :href="dashboard()" prefetch>
                                    Masuk ke Dashboard
                                    <ArrowRight class="size-4" />
                                </Link>
                            </Button>

                            <template v-else>
                                <Button
                                    size="lg"
                                    as-child
                                    class="bg-emerald-700 text-white hover:bg-emerald-800 dark:bg-emerald-600 dark:hover:bg-emerald-500"
                                >
                                    <Link :href="login()" prefetch>
                                        <LogIn class="size-4" />
                                        Login
                                    </Link>
                                </Button>

                                <Button size="lg" variant="outline" as-child>
                                    <Link :href="register()" prefetch>
                                        <UserPlus class="size-4" />
                                        Register
                                    </Link>
                                </Button>
                            </template>
                        </div>

                        <!-- Quick Highlights -->
                        <div
                            class="mt-8 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-medium text-muted-foreground sm:text-sm"
                        >
                            <span class="inline-flex items-center gap-1.5">
                                <CheckCircle2
                                    class="size-4 text-emerald-600 dark:text-emerald-400"
                                />
                                Simpan jawaban otomatis
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <CheckCircle2
                                    class="size-4 text-emerald-600 dark:text-emerald-400"
                                />
                                Timer ujian sinkron
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <CheckCircle2
                                    class="size-4 text-emerald-600 dark:text-emerald-400"
                                />
                                Penilaian langsung
                            </span>
                        </div>
                    </div>

                    <!-- Right Card: Alur Ujian -->
                    <div class="lg:col-span-5">
                        <div
                            class="rounded-2xl border border-border/80 bg-card p-6 shadow-sm sm:p-7"
                        >
                            <div
                                class="mb-5 flex items-center justify-between border-b border-border/60 pb-4"
                            >
                                <div>
                                    <p
                                        class="text-xs font-semibold tracking-wider text-emerald-700 uppercase dark:text-emerald-400"
                                    >
                                        Panduan Singkat
                                    </p>
                                    <h2
                                        class="mt-0.5 text-lg font-semibold text-card-foreground"
                                    >
                                        Alur Pelaksanaan Ujian
                                    </h2>
                                </div>
                                <span
                                    class="flex size-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300"
                                >
                                    <ShieldCheck class="size-5" />
                                </span>
                            </div>

                            <ol class="flex flex-col gap-5">
                                <li
                                    v-for="(step, index) in steps"
                                    :key="step.title"
                                    class="flex items-start gap-3.5"
                                >
                                    <span
                                        class="flex size-8 shrink-0 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-xs font-semibold text-emerald-800 dark:border-emerald-800/60 dark:bg-emerald-950/60 dark:text-emerald-200"
                                    >
                                        {{ index + 1 }}
                                    </span>
                                    <div class="min-w-0">
                                        <div
                                            class="flex items-center gap-1.5 text-sm font-medium text-card-foreground"
                                        >
                                            <component
                                                :is="step.icon"
                                                class="size-3.5 shrink-0 text-emerald-700 dark:text-emerald-400"
                                            />
                                            <span>{{ step.title }}</span>
                                        </div>
                                        <p
                                            class="mt-1 text-xs leading-relaxed text-muted-foreground"
                                        >
                                            {{ step.description }}
                                        </p>
                                    </div>
                                </li>
                            </ol>
                        </div>
                    </div>
                </div>

                <!-- Feature Cards -->
                <div class="mt-12 grid gap-4 sm:grid-cols-3 lg:mt-16">
                    <div
                        v-for="feature in features"
                        :key="feature.title"
                        class="rounded-xl border border-border/70 bg-card/60 p-5 transition-colors hover:border-emerald-300/80 dark:hover:border-emerald-800/80"
                    >
                        <div
                            class="mb-3 flex size-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700 dark:bg-emerald-950/70 dark:text-emerald-300"
                        >
                            <component :is="feature.icon" class="size-4" />
                        </div>
                        <h3 class="text-sm font-semibold text-foreground">
                            {{ feature.title }}
                        </h3>
                        <p
                            class="mt-1.5 text-xs leading-relaxed text-muted-foreground"
                        >
                            {{ feature.description }}
                        </p>
                    </div>
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer class="border-t border-border/60 py-5">
            <div
                class="mx-auto flex w-full max-w-6xl flex-col items-center justify-between gap-2 px-4 text-xs text-muted-foreground sm:flex-row sm:px-6 lg:px-8"
            >
                <span>&copy; {{ currentYear }} {{ appName }}</span>
                <span>Sistem Ujian Computer-Assisted Test (CAT)</span>
            </div>
        </footer>
    </div>
</template>
