<?php

use App\Models\Permission;
use App\Models\Question;
use App\Models\QuestionPackage;
use App\Models\User;

it('creates a question with one correct option for an authorized admin', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo(
        Permission::findOrCreate('question-packages.view', 'web'),
        Permission::findOrCreate('question-packages.create', 'web'),
    );
    $package = QuestionPackage::factory()->create();

    $response = $this->actingAs($admin)
        ->post(route('question-packages.questions.store', $package), [
            'content' => 'Berapakah 2 + 2?',
            'points' => 2.5,
            'options' => [
                ['content' => '4', 'is_correct' => true],
                ['content' => '5', 'is_correct' => false],
            ],
        ]);

    $response->assertRedirect();
    $question = Question::query()->firstOrFail();
    $this->assertDatabaseHas('questions', [
        'id' => $question->id,
        'question_package_id' => $package->id,
        'content' => 'Berapakah 2 + 2?',
        'points' => 2.5,
    ]);
    $this->assertDatabaseHas('question_options', [
        'question_id' => $question->id,
        'content' => '4',
        'is_correct' => true,
    ]);
});

it('rejects a question unless exactly one option is correct', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo(
        Permission::findOrCreate('question-packages.view', 'web'),
        Permission::findOrCreate('question-packages.create', 'web'),
    );
    $package = QuestionPackage::factory()->create();

    $response = $this->actingAs($admin)
        ->post(route('question-packages.questions.store', $package), [
            'content' => 'Pilih jawaban yang benar.',
            'points' => 1,
            'options' => [
                ['content' => 'Pilihan A', 'is_correct' => true],
                ['content' => 'Pilihan B', 'is_correct' => true],
            ],
        ]);

    $response->assertSessionHasErrors('options');
    $this->assertDatabaseCount('questions', 0);
    $this->assertDatabaseCount('question_options', 0);
});

it('forbids users without package permissions from managing question packages', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('question-packages.index'))
        ->assertForbidden();
});

it('downloads the excel import template for authorized users', function () {
    $manager = User::factory()->create();
    $manager->givePermissionTo(Permission::findOrCreate('question-packages.view', 'web'));

    $response = $this->actingAs($manager)
        ->get(route('question-packages.questions.template'))
        ->assertOk();

    $response->assertDownload('Template_Import_Soal_CBT.xlsx');
});
