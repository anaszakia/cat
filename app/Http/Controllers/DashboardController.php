<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\QuestionPackage;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the application dashboard.
     */
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->hasAnyRole(['Admin', 'Super Admin'])) {
            return Inertia::render('participant/Dashboard', [
                'assignedExamsCount' => Exam::query()
                    ->whereHas('participants', fn ($query) => $query->where('users.id', $user->id))
                    ->count(),
            ]);
        }

        $now = now();

        $examCountsByStatus = Exam::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $publishedExamsCount = (int) ($examCountsByStatus->get('published') ?? 0);
        $draftExamsCount = (int) ($examCountsByStatus->get('draft') ?? 0);
        $closedExamsCount = (int) ($examCountsByStatus->get('closed') ?? 0);

        $activeExamsCount = Exam::query()
            ->where('status', 'published')
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now)
            ->count();

        $totalParticipants = User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', 'Peserta'))
            ->count();

        $activeParticipants = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->where('name', 'Peserta'))
            ->count();

        $averageScore = ExamAttempt::query()
            ->whereIn('status', ['submitted', 'expired'])
            ->whereNotNull('score')
            ->avg('score');

        $stats = [
            'total_question_packages' => QuestionPackage::query()->count(),
            'total_questions' => Question::query()->count(),
            'total_exams' => $publishedExamsCount + $draftExamsCount + $closedExamsCount,
            'active_exams' => $activeExamsCount,
            'published_exams' => $publishedExamsCount,
            'draft_exams' => $draftExamsCount,
            'closed_exams' => $closedExamsCount,
            'total_users' => User::countForDashboard(),
            'total_participants' => $totalParticipants,
            'active_participants' => $activeParticipants,
            'in_progress_attempts' => ExamAttempt::query()->where('status', 'in_progress')->count(),
            'completed_attempts' => ExamAttempt::query()->whereIn('status', ['submitted', 'expired'])->count(),
            'average_score' => $averageScore !== null ? round((float) $averageScore, 2) : null,
        ];

        $recentExams = Exam::query()
            ->select(['id', 'question_package_id', 'title', 'starts_at', 'ends_at', 'duration_minutes', 'status'])
            ->with('questionPackage:id,name')
            ->withCount(['participants', 'attempts'])
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (Exam $exam): array => [
                'id' => $exam->id,
                'title' => $exam->title,
                'question_package' => $exam->questionPackage?->name,
                'starts_at' => $exam->starts_at->toIso8601String(),
                'ends_at' => $exam->ends_at->toIso8601String(),
                'duration_minutes' => $exam->duration_minutes,
                'status' => $exam->status,
                'is_ongoing' => $exam->status === 'published'
                    && $exam->starts_at->lte($now)
                    && $exam->ends_at->gte($now),
                'participants_count' => (int) ($exam->participants_count ?? 0),
                'attempts_count' => (int) ($exam->attempts_count ?? 0),
            ])
            ->values()
            ->all();

        $recentAttempts = ExamAttempt::query()
            ->select(['id', 'exam_id', 'user_id', 'attempt_number', 'status', 'score', 'started_at', 'submitted_at'])
            ->with([
                'exam:id,title',
                'user:id,name,email',
            ])
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn (ExamAttempt $attempt): array => [
                'id' => $attempt->id,
                'exam_id' => $attempt->exam_id,
                'exam_title' => $attempt->exam->title,
                'participant_name' => $attempt->user->name,
                'participant_email' => $attempt->user->email,
                'attempt_number' => $attempt->attempt_number,
                'status' => $attempt->status,
                'score' => $attempt->score !== null ? (float) $attempt->score : null,
                'started_at' => $attempt->started_at->toIso8601String(),
                'submitted_at' => $attempt->submitted_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        $questionPackagesSummary = QuestionPackage::query()
            ->select(['id', 'name'])
            ->withCount(['questions', 'exams'])
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (QuestionPackage $package): array => [
                'id' => $package->id,
                'name' => $package->name,
                'questions_count' => (int) ($package->questions_count ?? 0),
                'exams_count' => (int) ($package->exams_count ?? 0),
            ])
            ->values()
            ->all();

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'recentExams' => $recentExams,
            'recentAttempts' => $recentAttempts,
            'questionPackagesSummary' => $questionPackagesSummary,
            'recentActivities' => Activity::recentForDashboard(),
        ]);
    }
}
