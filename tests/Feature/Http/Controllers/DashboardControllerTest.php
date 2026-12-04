<?php

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\QuestionPackage;
use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('renders CBT dashboard statistics and summaries for admins', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('Admin', 'web'));

    $participantRole = Role::findOrCreate('Peserta', 'web');
    $activeParticipant = User::factory()->create(['is_active' => true]);
    $activeParticipant->assignRole($participantRole);

    $inactiveParticipant = User::factory()->create(['is_active' => false]);
    $inactiveParticipant->assignRole($participantRole);

    $package = QuestionPackage::factory()->create(['name' => 'Paket TWK']);
    Question::factory()->count(3)->create(['question_package_id' => $package->id]);

    $ongoingExam = Exam::factory()->create([
        'question_package_id' => $package->id,
        'title' => 'Ujian Berlangsung',
        'status' => 'published',
        'starts_at' => now()->subMinutes(15),
        'ends_at' => now()->addHour(),
    ]);
    $ongoingExam->participants()->attach($activeParticipant->id);

    Exam::factory()->create([
        'question_package_id' => $package->id,
        'title' => 'Ujian Draft',
        'status' => 'draft',
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDays(2),
    ]);

    ExamAttempt::factory()->create([
        'exam_id' => $ongoingExam->id,
        'user_id' => $activeParticipant->id,
        'attempt_number' => 1,
        'status' => 'submitted',
        'score' => 85.50,
        'submitted_at' => now(),
    ]);

    ExamAttempt::factory()->create([
        'exam_id' => $ongoingExam->id,
        'user_id' => $inactiveParticipant->id,
        'attempt_number' => 1,
        'status' => 'in_progress',
        'score' => null,
    ]);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('stats.total_question_packages', 1)
            ->where('stats.total_questions', 3)
            ->where('stats.total_exams', 2)
            ->where('stats.active_exams', 1)
            ->where('stats.published_exams', 1)
            ->where('stats.draft_exams', 1)
            ->where('stats.closed_exams', 0)
            ->where('stats.total_users', 3)
            ->where('stats.total_participants', 2)
            ->where('stats.active_participants', 1)
            ->where('stats.in_progress_attempts', 1)
            ->where('stats.completed_attempts', 1)
            ->where('stats.average_score', 85.5)
            ->has('recentExams', 2)
            ->has('recentAttempts', 2)
            ->has('questionPackagesSummary', 1)
            ->where('questionPackagesSummary.0.questions_count', 3)
            ->where('questionPackagesSummary.0.exams_count', 2)
            ->has('recentActivities'),
        );
});

it('renders a participant dashboard with only their assigned exam count', function () {
    $participant = User::factory()->create();
    $participant->assignRole(Role::findOrCreate('Peserta', 'web'));

    $otherParticipant = User::factory()->create();
    $assignedExam = Exam::factory()->create();
    $otherExam = Exam::factory()->create();
    $assignedExam->participants()->attach($participant->id);
    $otherExam->participants()->attach($otherParticipant->id);

    $this->actingAs($participant)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('participant/Dashboard')
            ->where('assignedExamsCount', 1),
        );
});

it('keeps the admin dashboard for super admins who also have the participant role', function () {
    $user = User::factory()->create();
    $user->assignRole(
        Role::findOrCreate('Super Admin', 'web'),
        Role::findOrCreate('Peserta', 'web'),
    );

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Dashboard'));
});
