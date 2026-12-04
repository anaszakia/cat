<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExamAttemptService
{
    public function start(Exam $exam, User $participant): ExamAttempt
    {
        return DB::transaction(function () use ($exam, $participant): ExamAttempt {
            $assignment = DB::table('exam_participants')
                ->where('exam_id', $exam->id)
                ->where('user_id', $participant->id)
                ->lockForUpdate()
                ->first();

            abort_if($assignment === null, 404);
            abort_unless($participant->is_active, 403);

            $lockedExam = Exam::query()
                ->with('questionPackage.questions.options')
                ->lockForUpdate()
                ->findOrFail($exam->id);

            $now = now();

            if ($lockedExam->status !== 'published' || $now->lt($lockedExam->starts_at) || $now->gte($lockedExam->ends_at)) {
                throw ValidationException::withMessages([
                    'exam' => 'Ujian tidak sedang tersedia.',
                ]);
            }

            $attempts = ExamAttempt::query()
                ->where('exam_id', $lockedExam->id)
                ->where('user_id', $participant->id)
                ->orderBy('attempt_number')
                ->lockForUpdate()
                ->get();

            $activeAttempt = $attempts->firstWhere('status', 'in_progress');
            if ($activeAttempt !== null && $now->lt($activeAttempt->expires_at)) {
                return $activeAttempt;
            }

            if ($activeAttempt !== null) {
                $this->finalize($activeAttempt, true);
                $attempts = $attempts->map(
                    fn (ExamAttempt $attempt): ExamAttempt => $attempt->id === $activeAttempt->id
                        ? $activeAttempt->refresh()
                        : $attempt,
                );
            }

            if ($attempts->count() >= $lockedExam->max_attempts) {
                throw ValidationException::withMessages([
                    'exam' => 'Batas percobaan ujian telah tercapai.',
                ]);
            }

            $questions = $lockedExam->questionPackage->questions;
            if ($questions->isEmpty()) {
                throw ValidationException::withMessages([
                    'exam' => 'Paket soal belum memiliki soal.',
                ]);
            }

            foreach ($questions as $question) {
                if ($question->options->count() < 2 || $question->options->where('is_correct', true)->count() !== 1) {
                    throw ValidationException::withMessages([
                        'exam' => 'Paket soal memiliki soal yang belum lengkap.',
                    ]);
                }
            }

            if ($lockedExam->shuffle_questions) {
                $questions = $questions->shuffle()->values();
            }

            $snapshot = $questions
                ->map(function ($question) use ($lockedExam): array {
                    $options = $question->options;
                    if ($lockedExam->shuffle_options) {
                        $options = $options->shuffle()->values();
                    }

                    return [
                        'id' => $question->id,
                        'content' => $question->content,
                        'points' => (float) $question->points,
                        'pembahasan' => $question->pembahasan,
                        'correct_option_id' => $question->options->firstWhere('is_correct', true)->id,
                        'options' => $options->map(fn ($option): array => [
                            'id' => $option->id,
                            'content' => $option->content,
                        ])->all(),
                    ];
                })
                ->all();

            $expiresAt = $now->copy()->addMinutes($lockedExam->duration_minutes);
            if ($lockedExam->ends_at->lt($expiresAt)) {
                $expiresAt = $lockedExam->ends_at;
            }

            return ExamAttempt::query()->create([
                'exam_id' => $lockedExam->id,
                'user_id' => $participant->id,
                'attempt_number' => $attempts->count() + 1,
                'status' => 'in_progress',
                'started_at' => $now,
                'expires_at' => $expiresAt,
                'question_snapshot' => $snapshot,
            ]);
        });
    }

    /**
     * @param  array<string|int, int|null>  $answers
     */
    public function saveAnswers(ExamAttempt $attempt, User $participant, array $answers): ExamAttempt
    {
        return DB::transaction(function () use ($attempt, $participant, $answers): ExamAttempt {
            $lockedAttempt = ExamAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            abort_unless($lockedAttempt->user_id === $participant->id, 404);

            if ($lockedAttempt->status !== 'in_progress') {
                throw ValidationException::withMessages([
                    'answers' => 'Percobaan ujian sudah ditutup.',
                ]);
            }

            if (now()->greaterThanOrEqualTo($lockedAttempt->expires_at)) {
                return $this->finalize($lockedAttempt, true);
            }

            $snapshotQuestions = collect($lockedAttempt->question_snapshot)
                ->keyBy(fn (array $question): string => (string) $question['id']);

            foreach ($answers as $questionId => $selectedOptionId) {
                $question = $snapshotQuestions->get((string) $questionId);
                if ($question === null) {
                    throw ValidationException::withMessages([
                        'answers' => 'Jawaban mengandung soal yang tidak termasuk dalam percobaan ini.',
                    ]);
                }

                if ($selectedOptionId !== null) {
                    $isOptionInQuestion = collect($question['options'])
                        ->contains(fn (array $option): bool => (int) $option['id'] === (int) $selectedOptionId);

                    if (! $isOptionInQuestion) {
                        throw ValidationException::withMessages([
                            'answers' => 'Pilihan jawaban tidak sesuai dengan soal.',
                        ]);
                    }
                }

                $lockedAttempt->answers()->updateOrCreate(
                    ['question_id' => (int) $questionId],
                    ['selected_option_id' => $selectedOptionId],
                );
            }

            return $lockedAttempt->refresh();
        });
    }

    public function expireIfNeeded(ExamAttempt $attempt): ExamAttempt
    {
        if ($attempt->status === 'in_progress' && now()->greaterThanOrEqualTo($attempt->expires_at)) {
            return $this->finalize($attempt, true);
        }

        return $attempt;
    }

    public function submit(ExamAttempt $attempt, User $participant): ExamAttempt
    {
        abort_unless($attempt->user_id === $participant->id, 404);

        return $this->finalize($attempt, now()->greaterThanOrEqualTo($attempt->expires_at));
    }

    private function finalize(ExamAttempt $attempt, bool $expired): ExamAttempt
    {
        return DB::transaction(function () use ($attempt, $expired): ExamAttempt {
            $lockedAttempt = ExamAttempt::query()->lockForUpdate()->findOrFail($attempt->id);

            if ($lockedAttempt->status !== 'in_progress') {
                return $lockedAttempt;
            }

            $selectedOptions = $lockedAttempt->answers()
                ->pluck('selected_option_id', 'question_id');

            $score = collect($lockedAttempt->question_snapshot)
                ->sum(function (array $question) use ($selectedOptions): float {
                    return (int) $selectedOptions->get($question['id']) === (int) $question['correct_option_id']
                        ? (float) $question['points']
                        : 0;
                });

            $lockedAttempt->update([
                'status' => $expired ? 'expired' : 'submitted',
                'submitted_at' => now(),
                'score' => round($score, 2),
            ]);

            return $lockedAttempt->refresh();
        });
    }
}
