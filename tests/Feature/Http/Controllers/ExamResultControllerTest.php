<?php

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Permission;
use App\Models\QuestionPackage;
use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('lists all exams with participant and attempt totals', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo(Permission::findOrCreate('exams.view', 'web'));
    $package = QuestionPackage::factory()->create();
    $olderExam = Exam::factory()->create([
        'question_package_id' => $package->id,
        'title' => 'Ujian Lama',
        'starts_at' => '2026-01-15 09:00:00',
        'ends_at' => '2026-01-15 10:00:00',
    ]);
    $newerExam = Exam::factory()->create([
        'question_package_id' => $package->id,
        'title' => 'Ujian Baru',
        'starts_at' => '2026-01-16 09:00:00',
        'ends_at' => '2026-01-16 10:00:00',
    ]);
    $participant = User::factory()->create();
    $newerExam->participants()->attach($participant->id);
    ExamAttempt::factory()->create([
        'exam_id' => $newerExam->id,
        'user_id' => $participant->id,
        'status' => 'submitted',
        'submitted_at' => '2026-01-16 09:30:00',
        'score' => 85,
    ]);

    $this->withoutVite()
        ->actingAs($admin)
        ->get(route('exam-results.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('exam-results/Index')
            ->has('exams.data', 2)
            ->where('exams.data.0.id', $newerExam->id)
            ->where('exams.data.0.participants_count', 1)
            ->where('exams.data.0.attempts_count', 1)
            ->where('exams.data.1.id', $olderExam->id),
        );
});

it('shows all participant attempts including former assignments', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo(Permission::findOrCreate('exams.view', 'web'));
    $exam = Exam::factory()->create();
    $unstartedParticipant = User::factory()->create([
        'name' => 'Anas Peserta',
        'email' => 'anas@example.test',
    ]);
    $attemptingParticipant = User::factory()->create([
        'name' => 'Budi Peserta',
        'email' => 'budi@example.test',
    ]);
    $formerParticipant = User::factory()->create([
        'name' => 'Citra Peserta',
        'email' => 'citra@example.test',
    ]);
    $exam->participants()->attach([
        $unstartedParticipant->id,
        $attemptingParticipant->id,
    ]);
    ExamAttempt::factory()->create([
        'exam_id' => $exam->id,
        'user_id' => $attemptingParticipant->id,
        'attempt_number' => 1,
        'status' => 'submitted',
        'submitted_at' => now(),
        'score' => 80,
    ]);
    ExamAttempt::factory()->create([
        'exam_id' => $exam->id,
        'user_id' => $attemptingParticipant->id,
        'attempt_number' => 2,
        'status' => 'expired',
        'submitted_at' => now(),
        'score' => 60,
    ]);
    ExamAttempt::factory()->create([
        'exam_id' => $exam->id,
        'user_id' => $formerParticipant->id,
        'status' => 'submitted',
        'submitted_at' => now(),
        'score' => 90,
    ]);

    $this->withoutVite()
        ->actingAs($admin)
        ->get(route('exam-results.show', $exam))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('exam-results/Show')
            ->where('exam.participants_count', 2)
            ->where('exam.attempts_count', 3)
            ->has('participants', 3)
            ->where('participants.0.id', $unstartedParticipant->id)
            ->where('participants.0.attempts', [])
            ->where('participants.1.id', $attemptingParticipant->id)
            ->where('participants.1.attempts.0.score', '80.00')
            ->where('participants.1.attempts.1.status', 'expired')
            ->where('participants.2.id', $formerParticipant->id)
            ->where('participants.2.is_assigned', false)
            ->where('participants.2.attempts.0.score', '90.00'),
        );
});

it('forbids participants from accessing admin exam results', function () {
    $participant = User::factory()->create();
    $participant->assignRole(Role::findOrCreate('Peserta', 'web'));
    $exam = Exam::factory()->create();

    $this->actingAs($participant)
        ->get(route('exam-results.index'))
        ->assertForbidden();

    $this->actingAs($participant)
        ->get(route('exam-results.show', $exam))
        ->assertForbidden();
});
