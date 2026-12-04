<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\QuestionPackage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ExamController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('exams/Index', [
            'exams' => Exam::query()
                ->with('questionPackage:id,name')
                ->with('participants:id')
                ->withCount(['participants', 'attempts'])
                ->orderByDesc('starts_at')
                ->paginate(10),
            'packages' => QuestionPackage::query()
                ->withCount('questions')
                ->orderBy('name')
                ->get(['id', 'name']),
            'participants' => $this->eligibleParticipants()->get(['id', 'name', 'email', 'is_active']),
        ]);
    }

    public function show(Exam $exam): Response
    {
        $exam->load('questionPackage:id,name');
        $participants = $exam->participants()
            ->orderBy('users.name')
            ->get(['users.id', 'users.name', 'users.email']);
        $availableParticipants = $this->eligibleParticipants()
            ->whereNotIn('users.id', $participants->pluck('id')->all())
            ->orderBy('users.name')
            ->get(['users.id', 'users.name', 'users.email']);

        $attemptsByUser = $exam->attempts()
            ->whereIn('user_id', $participants->pluck('id'))
            ->orderBy('attempt_number')
            ->get(['id', 'user_id', 'attempt_number', 'status', 'score', 'started_at', 'submitted_at'])
            ->groupBy('user_id');

        return Inertia::render('exams/Show', [
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'instructions' => $exam->instructions,
                'question_package' => $exam->questionPackage,
                'starts_at' => $exam->starts_at->toIso8601String(),
                'ends_at' => $exam->ends_at->toIso8601String(),
                'duration_minutes' => $exam->duration_minutes,
                'max_attempts' => $exam->max_attempts,
                'status' => $exam->status,
                'participants' => $participants->map(fn (User $participant): array => [
                    'id' => $participant->id,
                    'name' => $participant->name,
                    'email' => $participant->email,
                    'attempts' => $attemptsByUser->get($participant->id, collect())
                        ->map(fn ($attempt): array => [
                            'id' => $attempt->id,
                            'attempt_number' => $attempt->attempt_number,
                            'status' => $attempt->status,
                            'score' => $attempt->score,
                            'started_at' => $attempt->started_at?->toIso8601String(),
                            'submitted_at' => $attempt->submitted_at?->toIso8601String(),
                        ])
                        ->all(),
                ])->all(),
            ],
            'availableParticipants' => $availableParticipants,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedExam($request);
        $participantIds = $validated['participants'];
        unset($validated['participants']);

        $exam = DB::transaction(function () use ($validated, $participantIds): Exam {
            $exam = Exam::query()->create($validated);
            $exam->participants()->sync($participantIds);

            return $exam;
        });

        activity()
            ->causedBy($request->user())
            ->performedOn($exam)
            ->withProperties(['participant_ids' => $participantIds])
            ->log('Membuat ujian: '.$exam->title);

        return back()->with('success', 'Ujian berhasil dibuat.');
    }

    public function update(Request $request, Exam $exam): RedirectResponse
    {
        $validated = $this->validatedExam($request);
        $participantIds = $validated['participants'];
        unset($validated['participants']);

        DB::transaction(function () use ($exam, $validated, $participantIds): void {
            $exam->update($validated);
            $exam->participants()->sync($participantIds);
        });

        activity()
            ->causedBy($request->user())
            ->performedOn($exam)
            ->withProperties(['participant_ids' => $participantIds])
            ->log('Memperbarui ujian: '.$exam->title);

        return back()->with('success', 'Ujian berhasil diperbarui.');
    }

    public function addParticipants(Request $request, Exam $exam): RedirectResponse
    {
        $validated = $request->validate([
            'participants' => ['required', 'array', 'min:1'],
            'participants.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
        ]);
        $participantIds = array_map('intval', $validated['participants']);

        $addedParticipantIds = DB::transaction(function () use ($exam, $participantIds): array {
            $lockedExam = Exam::query()
                ->whereKey($exam->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $eligibleParticipantCount = $this->eligibleParticipants()
                ->whereIn('users.id', $participantIds)
                ->count();

            if ($eligibleParticipantCount !== count($participantIds)) {
                throw ValidationException::withMessages([
                    'participants' => 'Pilih peserta aktif yang memiliki role Peserta.',
                ]);
            }

            $assignedParticipantIds = array_map(
                'intval',
                $lockedExam->participants()->pluck('users.id')->all(),
            );
            $newParticipantIds = array_values(array_diff($participantIds, $assignedParticipantIds));

            if ($newParticipantIds !== []) {
                $lockedExam->participants()->syncWithoutDetaching($newParticipantIds);
            }

            return $newParticipantIds;
        });

        if ($addedParticipantIds === []) {
            return back()->with('success', 'Semua peserta yang dipilih sudah ditugaskan.');
        }

        activity()
            ->causedBy($request->user())
            ->performedOn($exam)
            ->withProperties(['participant_ids' => $addedParticipantIds])
            ->log('Menambahkan peserta ke ujian: '.$exam->title);

        return back()->with('success', count($addedParticipantIds).' peserta berhasil ditambahkan.');
    }

    public function destroy(Request $request, Exam $exam): RedirectResponse
    {
        if ($exam->attempts()->exists()) {
            return back()->withErrors([
                'message' => 'Ujian yang sudah memiliki percobaan tidak dapat dihapus. Ubah statusnya menjadi ditutup.',
            ]);
        }

        $examTitle = $exam->title;
        $exam->delete();

        activity()
            ->causedBy($request->user())
            ->log('Menghapus ujian: '.$examTitle);

        return back()->with('success', 'Ujian berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedExam(Request $request): array
    {
        $validated = $request->validate([
            'question_package_id' => ['required', 'integer', 'exists:question_packages,id'],
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:10000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'max_attempts' => ['required', 'integer', 'min:1', 'max:10'],
            'shuffle_questions' => ['required', 'boolean'],
            'shuffle_options' => ['required', 'boolean'],
            'results_visible' => ['required', 'boolean'],
            'status' => ['required', 'in:draft,published,closed'],
            'participants' => ['required', 'array', 'min:1'],
            'participants.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
        ]);

        $eligibleParticipantCount = $this->eligibleParticipants()
            ->whereIn('users.id', $validated['participants'])
            ->count();

        if ($eligibleParticipantCount !== count($validated['participants'])) {
            throw ValidationException::withMessages([
                'participants' => 'Pilih peserta aktif yang memiliki role Peserta.',
            ]);
        }

        if ($validated['status'] === 'published') {
            $package = QuestionPackage::query()
                ->findOrFail((int) $validated['question_package_id']);
            $package->load('questions.options');

            if ($package->questions->isEmpty()) {
                throw ValidationException::withMessages([
                    'question_package_id' => 'Paket soal harus berisi soal sebelum ujian diterbitkan.',
                ]);
            }

            foreach ($package->questions as $question) {
                if ($question->options->count() < 2 || $question->options->where('is_correct', true)->count() !== 1) {
                    throw ValidationException::withMessages([
                        'question_package_id' => 'Semua soal harus memiliki minimal dua pilihan dan tepat satu jawaban benar.',
                    ]);
                }
            }
        }

        $validated['participants'] = array_map('intval', $validated['participants']);

        return $validated;
    }

    /**
     * @return Builder<User>
     */
    private function eligibleParticipants(): Builder
    {
        return User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('name', 'Peserta'))
            ->whereDoesntHave('roles', fn ($query) => $query->where('name', 'Super Admin'));
    }
}
