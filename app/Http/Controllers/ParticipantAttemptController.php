<?php

namespace App\Http\Controllers;

use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\User;
use App\Services\ExamAttemptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ParticipantAttemptController extends Controller
{
    public function history(Request $request, ExamAttemptService $attemptService): Response
    {
        /** @var User $participant */
        $participant = $request->user();
        abort_unless($participant->is_active, 403);

        $expiredAttempts = ExamAttempt::query()
            ->where('user_id', $participant->id)
            ->where('status', 'in_progress')
            ->where('expires_at', '<=', now())
            ->get(['id', 'status', 'expires_at']);

        foreach ($expiredAttempts as $expiredAttempt) {
            $attemptService->expireIfNeeded($expiredAttempt);
        }

        $attempts = ExamAttempt::query()
            ->where('user_id', $participant->id)
            ->whereIn('status', ['submitted', 'expired'])
            ->with('exam:id,title,results_visible')
            ->select(['id', 'exam_id', 'attempt_number', 'status', 'submitted_at', 'score'])
            ->latest('submitted_at')
            ->latest('id')
            ->paginate(10);

        return Inertia::render('participant/history/Index', [
            'attempts' => [
                'data' => $attempts->getCollection()
                    ->map(fn (ExamAttempt $attempt): array => [
                        'id' => $attempt->id,
                        'exam_title' => $attempt->exam->title,
                        'attempt_number' => $attempt->attempt_number,
                        'status' => $attempt->status,
                        'submitted_at' => $attempt->submitted_at?->toIso8601String(),
                        'score' => $attempt->exam->results_visible ? $attempt->score : null,
                        'can_review' => $attempt->exam->results_visible,
                    ])
                    ->values()
                    ->all(),
                'current_page' => $attempts->currentPage(),
                'last_page' => $attempts->lastPage(),
                'total' => $attempts->total(),
            ],
        ]);
    }

    public function show(Request $request, ExamAttempt $attempt, ExamAttemptService $attemptService): Response
    {
        /** @var User $participant */
        $participant = $request->user();
        abort_unless($attempt->user_id === $participant->id, 404);

        $attempt = $attemptService->expireIfNeeded($attempt);
        $attempt->load('exam:id,title,results_visible');

        $questions = collect($attempt->question_snapshot)
            ->map(fn (array $question): array => [
                'id' => $question['id'],
                'content' => $question['content'],
                'options' => $question['options'],
            ])
            ->values()
            ->all();

        $answers = $attempt->answers()
            ->pluck('selected_option_id', 'question_id')
            ->map(fn ($optionId): ?int => $optionId === null ? null : (int) $optionId)
            ->all();

        return Inertia::render('participant/attempts/Show', [
            'attempt' => [
                'id' => $attempt->id,
                'status' => $attempt->status,
                'started_at' => $attempt->started_at->toIso8601String(),
                'expires_at' => $attempt->expires_at->toIso8601String(),
                'exam_title' => $attempt->exam->title,
                'results_visible' => $attempt->exam->results_visible,
                'score' => $attempt->status !== 'in_progress' && $attempt->exam->results_visible
                    ? $attempt->score
                    : null,
            ],
            'questions' => $questions,
            'answers' => $answers,
        ]);
    }

    public function review(
        Request $request,
        ExamAttempt $attempt,
        ExamAttemptService $attemptService,
    ): Response {
        /** @var User $participant */
        $participant = $request->user();
        abort_unless($participant->is_active, 403);
        abort_unless($attempt->user_id === $participant->id, 404);

        $attempt = $attemptService->expireIfNeeded($attempt);
        $attempt->load('exam:id,title,results_visible');

        abort_unless(in_array($attempt->status, ['submitted', 'expired'], true), 404);
        abort_unless($attempt->exam->results_visible, 403);

        $snapshotQuestions = collect($attempt->question_snapshot);
        $currentExplanations = Question::query()
            ->whereIn('id', $snapshotQuestions->pluck('id'))
            ->pluck('pembahasan', 'id');
        $answers = $attempt->answers()
            ->pluck('selected_option_id', 'question_id')
            ->map(fn ($optionId): ?int => $optionId === null ? null : (int) $optionId);

        $questions = $snapshotQuestions
            ->values()
            ->map(function (array $question, int $index) use ($answers, $currentExplanations): array {
                $selectedOptionId = $answers->get($question['id']);
                $correctOptionId = (int) $question['correct_option_id'];

                return [
                    'number' => $index + 1,
                    'content' => $question['content'],
                    'selected_option_id' => $selectedOptionId,
                    'is_correct' => $selectedOptionId !== null && $selectedOptionId === $correctOptionId,
                    'explanation' => array_key_exists('pembahasan', $question)
                        ? $question['pembahasan']
                        : $currentExplanations->get($question['id']),
                    'options' => collect($question['options'])
                        ->map(fn (array $option): array => [
                            'id' => (int) $option['id'],
                            'content' => $option['content'],
                            'is_correct' => (int) $option['id'] === $correctOptionId,
                            'is_selected' => $selectedOptionId !== null
                                && (int) $option['id'] === $selectedOptionId,
                        ])
                        ->all(),
                ];
            })
            ->all();

        return Inertia::render('participant/history/Review', [
            'attempt' => [
                'id' => $attempt->id,
                'exam_title' => $attempt->exam->title,
                'attempt_number' => $attempt->attempt_number,
                'status' => $attempt->status,
                'submitted_at' => $attempt->submitted_at?->toIso8601String(),
                'score' => $attempt->score,
            ],
            'questions' => $questions,
        ]);
    }

    public function updateAnswers(
        Request $request,
        ExamAttempt $attempt,
        ExamAttemptService $attemptService,
    ): RedirectResponse {
        /** @var User $participant */
        $participant = $request->user();
        abort_unless($attempt->user_id === $participant->id, 404);

        $validated = $request->validate([
            'answers' => ['required', 'array'],
            'answers.*' => ['nullable', 'integer'],
        ]);

        $attempt = $attemptService->saveAnswers($attempt, $participant, $validated['answers']);
        if ($attempt->status !== 'in_progress') {
            return redirect()->route('participant.attempts.show', $attempt);
        }

        return back()->with('success', 'Jawaban tersimpan.');
    }

    public function submit(
        Request $request,
        ExamAttempt $attempt,
        ExamAttemptService $attemptService,
    ): RedirectResponse {
        /** @var User $participant */
        $participant = $request->user();
        $attemptService->submit($attempt, $participant);

        return redirect()->route('participant.attempts.show', $attempt);
    }
}
