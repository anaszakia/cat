<?php

use App\Models\Exam;
use App\Models\Question;
use App\Models\QuestionPackage;
use App\Models\User;

it('does not start an exam that is not assigned to the participant', function () {
    $participant = User::factory()->create();
    $exam = Exam::factory()->create();

    $this->actingAs($participant)
        ->post(route('participant.exams.start', $exam))
        ->assertNotFound();

    $this->assertDatabaseCount('exam_attempts', 0);
});

it('does not allow a deactivated participant to start an assigned exam', function () {
    $this->travelTo('2026-01-15 10:00:00');

    $participant = User::factory()->create(['is_active' => false]);
    $package = QuestionPackage::factory()->create();
    $question = Question::factory()->create(['question_package_id' => $package->id]);
    $question->options()->createMany([
        ['content' => 'Benar', 'is_correct' => true, 'position' => 0],
        ['content' => 'Salah', 'is_correct' => false, 'position' => 1],
    ]);
    $exam = Exam::factory()->create([
        'question_package_id' => $package->id,
        'starts_at' => now()->subMinute(),
        'ends_at' => now()->addHour(),
    ]);
    $exam->participants()->attach($participant->id);

    $this->actingAs($participant)
        ->post(route('participant.exams.start', $exam))
        ->assertForbidden();

    $this->assertDatabaseCount('exam_attempts', 0);
});
