<?php

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Permission;
use App\Models\Question;
use App\Models\QuestionPackage;
use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
});

it('saves answers and scores from the attempt snapshot without exposing the answer key', function () {
    $this->travelTo('2026-01-15 10:00:00');

    $participant = User::factory()->create();
    $package = QuestionPackage::factory()->create();
    $question = Question::factory()->create([
        'question_package_id' => $package->id,
        'content' => 'Berapakah 2 + 2?',
        'points' => 2.5,
    ]);
    $correctOption = $question->options()->create([
        'content' => '4',
        'is_correct' => true,
        'position' => 0,
    ]);
    $question->options()->create([
        'content' => '5',
        'is_correct' => false,
        'position' => 1,
    ]);
    $exam = Exam::factory()->create([
        'question_package_id' => $package->id,
        'starts_at' => now()->subMinute(),
        'ends_at' => now()->addHour(),
        'duration_minutes' => 30,
        'results_visible' => false,
    ]);
    $exam->participants()->attach($participant->id);

    $this->actingAs($participant)
        ->post(route('participant.exams.start', $exam))
        ->assertRedirect();

    $attempt = ExamAttempt::query()->firstOrFail();
    $this->get(route('participant.attempts.show', $attempt))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('participant/attempts/Show')
            ->where('questions.0.content', 'Berapakah 2 + 2?')
            ->has('questions.0.options', 2)
            ->missing('questions.0.correct_option_id')
            ->missing('questions.0.pembahasan'),
        );

    $question->update(['content' => 'Konten soal telah berubah']);
    $question->options()->delete();

    $this->post(route('participant.attempts.answers.update', $attempt), [
        'answers' => [$question->id => $correctOption->id],
    ])->assertRedirect();

    $this->assertDatabaseHas('attempt_answers', [
        'exam_attempt_id' => $attempt->id,
        'question_id' => $question->id,
        'selected_option_id' => $correctOption->id,
    ]);

    $this->post(route('participant.attempts.submit', $attempt))
        ->assertRedirect(route('participant.attempts.show', $attempt));

    $attempt->refresh();
    expect($attempt->status)->toBe('submitted');
    expect((float) $attempt->score)->toBe(2.5);
    $this->assertDatabaseHas('exam_attempts', [
        'id' => $attempt->id,
        'status' => 'submitted',
        'score' => 2.5,
    ]);
});

it('expires an attempt at the server deadline and scores the last saved answer', function () {
    $this->travelTo('2026-01-15 10:00:00');

    $participant = User::factory()->create();
    $package = QuestionPackage::factory()->create();
    $question = Question::factory()->create([
        'question_package_id' => $package->id,
        'points' => 3,
    ]);
    $correctOption = $question->options()->create([
        'content' => 'Benar',
        'is_correct' => true,
        'position' => 0,
    ]);
    $question->options()->create([
        'content' => 'Salah',
        'is_correct' => false,
        'position' => 1,
    ]);
    $exam = Exam::factory()->create([
        'question_package_id' => $package->id,
        'starts_at' => now()->subMinute(),
        'ends_at' => now()->addHour(),
        'duration_minutes' => 1,
    ]);
    $exam->participants()->attach($participant->id);

    $this->actingAs($participant)
        ->post(route('participant.exams.start', $exam))
        ->assertRedirect();
    $attempt = ExamAttempt::query()->firstOrFail();

    $this->post(route('participant.attempts.answers.update', $attempt), [
        'answers' => [$question->id => $correctOption->id],
    ])->assertRedirect();

    $this->travel(1)->minutes();
    $this->get(route('participant.attempts.show', $attempt))->assertOk();

    $attempt->refresh();
    expect($attempt->status)->toBe('expired');
    expect((float) $attempt->score)->toBe(3.0);
});

it('hides an attempt from a different participant', function () {
    $owner = User::factory()->create();
    $otherParticipant = User::factory()->create();
    $attempt = ExamAttempt::factory()->create(['user_id' => $owner->id]);

    $this->actingAs($otherParticipant)
        ->get(route('participant.attempts.show', $attempt))
        ->assertNotFound();
});

it('lists only completed attempts belonging to the participant and finalizes expired attempts', function () {
    $this->travelTo('2026-01-15 10:00:00');

    $participant = User::factory()->create();
    $participantRole = Role::findOrCreate('Peserta', 'web');
    $participantRole->givePermissionTo(Permission::findOrCreate('participant-history.view', 'web'));
    $participant->assignRole($participantRole);

    $exam = Exam::factory()->create(['results_visible' => false]);
    $submittedAttempt = ExamAttempt::factory()->create([
        'exam_id' => $exam->id,
        'user_id' => $participant->id,
        'attempt_number' => 1,
        'status' => 'submitted',
        'submitted_at' => now()->subHour(),
        'score' => 5,
    ]);
    $expiredAttempt = ExamAttempt::factory()->create([
        'exam_id' => $exam->id,
        'user_id' => $participant->id,
        'attempt_number' => 2,
        'status' => 'in_progress',
        'expires_at' => now()->subMinute(),
        'question_snapshot' => [],
    ]);
    ExamAttempt::factory()->create([
        'exam_id' => $exam->id,
        'user_id' => $participant->id,
        'attempt_number' => 3,
        'status' => 'in_progress',
        'expires_at' => now()->addHour(),
    ]);

    $otherParticipant = User::factory()->create();
    ExamAttempt::factory()->create([
        'user_id' => $otherParticipant->id,
        'status' => 'submitted',
        'submitted_at' => now(),
    ]);

    $this->actingAs($participant)
        ->get(route('participant.history.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('participant/history/Index')
            ->has('attempts.data', 2)
            ->where('attempts.total', 2)
            ->where('attempts.data.0.status', 'expired')
            ->where('attempts.data.0.score', null)
            ->where('attempts.data.0.can_review', false)
            ->where('attempts.data.1.id', $submittedAttempt->id),
        );

    expect($expiredAttempt->refresh()->status)->toBe('expired');
});

it('shows snapshotted answers and explanations after results are visible', function () {
    $this->travelTo('2026-01-15 10:00:00');

    $participant = User::factory()->create();
    $participantRole = Role::findOrCreate('Peserta', 'web');
    $participantRole->givePermissionTo(Permission::findOrCreate('participant-history.view', 'web'));
    $participant->assignRole($participantRole);

    $package = QuestionPackage::factory()->create();
    $question = Question::factory()->create([
        'question_package_id' => $package->id,
        'content' => 'Berapakah 2 + 2?',
        'pembahasan' => 'Penjelasan saat ujian berlangsung.',
        'points' => 2.5,
    ]);
    $correctOption = $question->options()->create([
        'content' => '4',
        'is_correct' => true,
        'position' => 0,
    ]);
    $question->options()->create([
        'content' => '5',
        'is_correct' => false,
        'position' => 1,
    ]);
    $exam = Exam::factory()->create([
        'question_package_id' => $package->id,
        'starts_at' => now()->subMinute(),
        'ends_at' => now()->addHour(),
        'duration_minutes' => 30,
        'results_visible' => true,
    ]);
    $exam->participants()->attach($participant->id);

    $this->actingAs($participant)
        ->post(route('participant.exams.start', $exam))
        ->assertRedirect();

    $attempt = ExamAttempt::query()->firstOrFail();
    $question->update(['pembahasan' => 'Penjelasan yang diubah kemudian.']);

    $this->get(route('participant.attempts.review', $attempt))->assertNotFound();

    $this->post(route('participant.attempts.answers.update', $attempt), [
        'answers' => [$question->id => $correctOption->id],
    ])->assertRedirect();
    $this->post(route('participant.attempts.submit', $attempt))->assertRedirect();

    $this->get(route('participant.attempts.review', $attempt))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('participant/history/Review')
            ->where('attempt.exam_title', $exam->title)
            ->where('questions.0.explanation', 'Penjelasan saat ujian berlangsung.')
            ->where('questions.0.is_correct', true)
            ->where('questions.0.options.0.is_correct', true)
            ->where('questions.0.options.0.is_selected', true)
            ->where('questions.0.options.1.is_correct', false),
        );
});

it('uses the current question explanation for older attempts without a snapshot', function () {
    $participant = User::factory()->create();
    $participantRole = Role::findOrCreate('Peserta', 'web');
    $participantRole->givePermissionTo(Permission::findOrCreate('participant-history.view', 'web'));
    $participant->assignRole($participantRole);

    $package = QuestionPackage::factory()->create();
    $question = Question::factory()->create([
        'question_package_id' => $package->id,
        'pembahasan' => 'Pembahasan untuk percobaan lama.',
    ]);
    $correctOption = $question->options()->create([
        'content' => 'Benar',
        'is_correct' => true,
        'position' => 0,
    ]);
    $wrongOption = $question->options()->create([
        'content' => 'Salah',
        'is_correct' => false,
        'position' => 1,
    ]);
    $exam = Exam::factory()->create([
        'question_package_id' => $package->id,
        'results_visible' => true,
    ]);
    $attempt = ExamAttempt::factory()->create([
        'exam_id' => $exam->id,
        'user_id' => $participant->id,
        'status' => 'submitted',
        'submitted_at' => now(),
        'question_snapshot' => [[
            'id' => $question->id,
            'content' => $question->content,
            'points' => 1,
            'correct_option_id' => $correctOption->id,
            'options' => [
                ['id' => $correctOption->id, 'content' => 'Benar'],
                ['id' => $wrongOption->id, 'content' => 'Salah'],
            ],
        ]],
    ]);
    $attempt->answers()->create([
        'question_id' => $question->id,
        'selected_option_id' => $correctOption->id,
    ]);

    $this->actingAs($participant)
        ->get(route('participant.attempts.review', $attempt))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('questions.0.explanation', 'Pembahasan untuk percobaan lama.'),
        );
});

it('forbids participants from reviewing attempts before results are visible', function () {
    $participant = User::factory()->create();
    $participantRole = Role::findOrCreate('Peserta', 'web');
    $participantRole->givePermissionTo(Permission::findOrCreate('participant-history.view', 'web'));
    $participant->assignRole($participantRole);

    $exam = Exam::factory()->create(['results_visible' => false]);
    $attempt = ExamAttempt::factory()->create([
        'exam_id' => $exam->id,
        'user_id' => $participant->id,
        'status' => 'submitted',
        'submitted_at' => now(),
        'question_snapshot' => [],
    ]);

    $this->actingAs($participant)
        ->get(route('participant.attempts.review', $attempt))
        ->assertForbidden();
});

it('does not allow a participant to review an attempt owned by someone else', function () {
    $historyPermission = Permission::findOrCreate('participant-history.view', 'web');
    $participantRole = Role::findOrCreate('Peserta', 'web');
    $participantRole->givePermissionTo($historyPermission);

    $owner = User::factory()->create();
    $owner->assignRole($participantRole);
    $otherParticipant = User::factory()->create();
    $otherParticipant->assignRole($participantRole);
    $attempt = ExamAttempt::factory()->create([
        'user_id' => $owner->id,
        'status' => 'submitted',
        'submitted_at' => now(),
    ]);

    $this->actingAs($otherParticipant)
        ->get(route('participant.attempts.review', $attempt))
        ->assertNotFound();
});

it('forbids accounts without the participant history permission from viewing history', function () {
    Permission::findOrCreate('participant-history.view', 'web');

    $this->actingAs(User::factory()->create())
        ->get(route('participant.history.index'))
        ->assertForbidden();
});
