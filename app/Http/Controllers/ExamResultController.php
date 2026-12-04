<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class ExamResultController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('exam-results/Index', [
            'exams' => Exam::query()
                ->select(['id', 'question_package_id', 'title', 'starts_at', 'ends_at', 'status'])
                ->with('questionPackage:id,name')
                ->withCount(['participants', 'attempts'])
                ->orderByDesc('starts_at')
                ->orderByDesc('id')
                ->paginate(10),
        ]);
    }

    public function show(Exam $exam): Response
    {
        $exam->load([
            'questionPackage:id,name',
            'participants:id,name,email',
            'attempts.user:id,name,email',
        ]);

        $participants = $exam->participants->keyBy('id');
        $assignedParticipantIds = $exam->participants->modelKeys();

        foreach ($exam->attempts as $attempt) {
            if ($attempt->user !== null && ! $participants->has($attempt->user_id)) {
                $participants->put($attempt->user_id, $attempt->user);
            }
        }

        $attemptsByUser = $exam->attempts->groupBy('user_id');
        $participants = $participants
            ->sortBy(fn (User $participant): string => mb_strtolower($participant->name))
            ->map(function (User $participant) use ($attemptsByUser, $assignedParticipantIds): array {
                return [
                    'id' => $participant->id,
                    'name' => $participant->name,
                    'email' => $participant->email,
                    'is_assigned' => in_array($participant->id, $assignedParticipantIds, true),
                    'attempts' => $attemptsByUser
                        ->get($participant->id, collect())
                        ->sortBy('attempt_number')
                        ->map(fn (ExamAttempt $attempt): array => [
                            'id' => $attempt->id,
                            'attempt_number' => $attempt->attempt_number,
                            'status' => $attempt->status,
                            'score' => $attempt->score,
                            'started_at' => $attempt->started_at->toIso8601String(),
                            'submitted_at' => $attempt->submitted_at?->toIso8601String(),
                        ])
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();

        return Inertia::render('exam-results/Show', [
            'exam' => [
                'id' => $exam->id,
                'title' => $exam->title,
                'question_package' => $exam->questionPackage?->name,
                'starts_at' => $exam->starts_at->toIso8601String(),
                'ends_at' => $exam->ends_at->toIso8601String(),
                'duration_minutes' => $exam->duration_minutes,
                'max_attempts' => $exam->max_attempts,
                'status' => $exam->status,
                'participants_count' => $exam->participants->count(),
                'attempts_count' => $exam->attempts->count(),
            ],
            'participants' => $participants,
        ]);
    }
}
