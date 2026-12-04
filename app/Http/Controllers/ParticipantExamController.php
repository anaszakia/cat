<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Services\ExamAttemptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ParticipantExamController extends Controller
{
    public function index(Request $request, ExamAttemptService $attemptService): Response
    {
        /** @var User $participant */
        $participant = $request->user();
        abort_unless($participant->is_active, 403);

        $exams = Exam::query()
            ->whereHas('participants', fn ($query) => $query->where('users.id', $participant->id))
            ->with('questionPackage:id,name')
            ->with(['attempts' => fn ($query) => $query
                ->where('user_id', $participant->id)
                ->orderByDesc('attempt_number')])
            ->withCount(['attempts as participant_attempts_count' => fn ($query) => $query
                ->where('user_id', $participant->id)])
            ->orderByDesc('starts_at')
            ->paginate(10);

        $examRows = [];
        foreach ($exams as $exam) {
            $latestAttempt = $exam->attempts->first();
            if ($latestAttempt !== null) {
                $latestAttempt = $attemptService->expireIfNeeded($latestAttempt);
            }

            $attemptsUsed = $exam->participant_attempts_count;
            $status = $this->statusFor($exam, $latestAttempt, $attemptsUsed);

            $examRows[] = [
                'id' => $exam->id,
                'title' => $exam->title,
                'question_package' => $exam->questionPackage?->name,
                'starts_at' => $exam->starts_at->toIso8601String(),
                'ends_at' => $exam->ends_at->toIso8601String(),
                'duration_minutes' => $exam->duration_minutes,
                'max_attempts' => $exam->max_attempts,
                'attempts_used' => $attemptsUsed,
                'status' => $status,
                'active_attempt_id' => $latestAttempt?->status === 'in_progress' ? $latestAttempt->id : null,
                'latest_score' => $exam->results_visible ? $latestAttempt?->score : null,
            ];
        }

        return Inertia::render('participant/exams/Index', [
            'exams' => [
                'data' => $examRows,
                'current_page' => $exams->currentPage(),
                'last_page' => $exams->lastPage(),
                'total' => $exams->total(),
            ],
        ]);
    }

    public function show(Request $request, Exam $exam, ExamAttemptService $attemptService): Response|RedirectResponse
    {
        /** @var User $participant */
        $participant = $request->user();
        abort_unless($participant->is_active, 403);

        $isAssigned = $exam->participants()
            ->where('users.id', $participant->id)
            ->exists();
        abort_unless($isAssigned, 404);

        $exam->load('questionPackage:id,name');
        $attempts = $exam->attempts()
            ->where('user_id', $participant->id)
            ->orderByDesc('attempt_number')
            ->get();

        $latestAttempt = $attempts->first();
        if ($latestAttempt !== null) {
            $latestAttempt = $attemptService->expireIfNeeded($latestAttempt);
            if ($latestAttempt->status === 'in_progress') {
                return redirect()->route('participant.attempts.show', $latestAttempt);
            }
        }

        $attemptsUsed = $attempts->count();
        $status = $this->statusFor($exam, $latestAttempt, $attemptsUsed);

        return Inertia::render('participant/exams/Show', [
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'instructions' => $exam->instructions,
                'question_package' => $exam->questionPackage?->name,
                'starts_at' => $exam->starts_at->toIso8601String(),
                'ends_at' => $exam->ends_at->toIso8601String(),
                'duration_minutes' => $exam->duration_minutes,
                'max_attempts' => $exam->max_attempts,
                'attempts_used' => $attemptsUsed,
                'status' => $status,
                'can_start' => $status === 'available',
                'results_visible' => $exam->results_visible,
                'latest_score' => $exam->results_visible ? $latestAttempt?->score : null,
            ],
        ]);
    }

    public function start(Request $request, Exam $exam, ExamAttemptService $attemptService): RedirectResponse
    {
        /** @var User $participant */
        $participant = $request->user();
        $attempt = $attemptService->start($exam, $participant);

        return redirect()->route('participant.attempts.show', $attempt);
    }

    private function statusFor(Exam $exam, ?ExamAttempt $latestAttempt, int $attemptsUsed): string
    {
        if ($latestAttempt?->status === 'in_progress') {
            return 'in_progress';
        }

        if ($exam->status === 'closed' || now()->greaterThanOrEqualTo($exam->ends_at)) {
            return 'closed';
        }

        if (now()->lt($exam->starts_at)) {
            return 'upcoming';
        }

        if ($exam->status !== 'published') {
            return 'unavailable';
        }

        if ($attemptsUsed >= $exam->max_attempts) {
            return 'attempts_exhausted';
        }

        return 'available';
    }
}
