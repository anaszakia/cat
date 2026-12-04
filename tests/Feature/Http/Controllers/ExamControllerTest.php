<?php

use App\Models\Exam;
use App\Models\Permission;
use App\Models\QuestionPackage;
use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('creates an exam with its assigned active participants', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo(
        Permission::findOrCreate('exams.view', 'web'),
        Permission::findOrCreate('exams.create', 'web'),
    );
    $participant = User::factory()->create();
    $participant->assignRole(Role::findOrCreate('Peserta', 'web'));
    $package = QuestionPackage::factory()->create();

    $response = $this->actingAs($admin)
        ->post(route('exams.store'), [
            'question_package_id' => $package->id,
            'title' => 'Ujian Matematika',
            'instructions' => 'Baca soal dengan teliti.',
            'starts_at' => '2026-01-15 10:00:00',
            'ends_at' => '2026-01-15 12:00:00',
            'duration_minutes' => 60,
            'max_attempts' => 2,
            'shuffle_questions' => true,
            'shuffle_options' => false,
            'results_visible' => false,
            'status' => 'draft',
            'participants' => [$participant->id],
        ]);

    $response->assertRedirect();
    $exam = Exam::query()->firstOrFail();
    $this->assertDatabaseHas('exams', [
        'id' => $exam->id,
        'title' => 'Ujian Matematika',
        'status' => 'draft',
        'duration_minutes' => 60,
        'max_attempts' => 2,
    ]);
    $this->assertDatabaseHas('exam_participants', [
        'exam_id' => $exam->id,
        'user_id' => $participant->id,
    ]);
});

it('preserves Jakarta local time when saving and displaying the exam schedule', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo(
        Permission::findOrCreate('exams.view', 'web'),
        Permission::findOrCreate('exams.create', 'web'),
    );
    $participant = User::factory()->create();
    $participant->assignRole(Role::findOrCreate('Peserta', 'web'));
    $package = QuestionPackage::factory()->create();

    $this->actingAs($admin)
        ->post(route('exams.store'), [
            'question_package_id' => $package->id,
            'title' => 'Ujian Pagi',
            'instructions' => null,
            'starts_at' => '2026-01-15T09:00',
            'ends_at' => '2026-01-15T10:00',
            'duration_minutes' => 60,
            'max_attempts' => 1,
            'shuffle_questions' => false,
            'shuffle_options' => false,
            'results_visible' => false,
            'status' => 'draft',
            'participants' => [$participant->id],
        ])
        ->assertRedirect();

    $exam = Exam::query()->firstOrFail();

    $this->assertDatabaseHas('exams', [
        'id' => $exam->id,
        'starts_at' => '2026-01-15 09:00:00',
        'ends_at' => '2026-01-15 10:00:00',
    ]);

    $this->withoutVite()
        ->actingAs($admin)
        ->get(route('exams.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('exams/Index')
            ->where('exams.data.0.starts_at', '2026-01-15T02:00:00.000000Z')
            ->where('exams.data.0.ends_at', '2026-01-15T03:00:00.000000Z'),
        );

    $this->withoutVite()
        ->actingAs($admin)
        ->get(route('exams.show', $exam))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('exams/Show')
            ->where('exam.starts_at', '2026-01-15T09:00:00+07:00')
            ->where('exam.ends_at', '2026-01-15T10:00:00+07:00'),
        );
});

it('rejects assignments to accounts without the participant role', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo(
        Permission::findOrCreate('exams.view', 'web'),
        Permission::findOrCreate('exams.create', 'web'),
    );
    $user = User::factory()->create();
    $package = QuestionPackage::factory()->create();

    $response = $this->actingAs($admin)
        ->post(route('exams.store'), [
            'question_package_id' => $package->id,
            'title' => 'Ujian Matematika',
            'instructions' => null,
            'starts_at' => '2026-01-15 10:00:00',
            'ends_at' => '2026-01-15 12:00:00',
            'duration_minutes' => 60,
            'max_attempts' => 1,
            'shuffle_questions' => false,
            'shuffle_options' => false,
            'results_visible' => false,
            'status' => 'draft',
            'participants' => [$user->id],
        ]);

    $response->assertSessionHasErrors('participants');
    $this->assertDatabaseCount('exams', 0);
    $this->assertDatabaseCount('exam_participants', 0);
});

it('adds additional participants without removing existing assignments', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo(
        Permission::findOrCreate('exams.view', 'web'),
        Permission::findOrCreate('exams.edit', 'web'),
    );
    $participantRole = Role::findOrCreate('Peserta', 'web');
    $existingParticipant = User::factory()->create();
    $existingParticipant->assignRole($participantRole);
    $newParticipant = User::factory()->create();
    $newParticipant->assignRole($participantRole);
    $exam = Exam::factory()->create();
    $exam->participants()->attach($existingParticipant->id);

    $response = $this->actingAs($admin)
        ->post(route('exams.participants.store', $exam), [
            'participants' => [$newParticipant->id],
        ]);

    $response->assertRedirect()
        ->assertSessionHas('success', '1 peserta berhasil ditambahkan.');
    $this->assertDatabaseHas('exam_participants', [
        'exam_id' => $exam->id,
        'user_id' => $existingParticipant->id,
    ]);
    $this->assertDatabaseHas('exam_participants', [
        'exam_id' => $exam->id,
        'user_id' => $newParticipant->id,
    ]);
    $this->assertDatabaseCount('exam_participants', 2);
});

it('lists only eligible unassigned participants on the exam results page', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo(Permission::findOrCreate('exams.view', 'web'));
    $participantRole = Role::findOrCreate('Peserta', 'web');
    $assignedParticipant = User::factory()->create();
    $assignedParticipant->assignRole($participantRole);
    $availableParticipant = User::factory()->create();
    $availableParticipant->assignRole($participantRole);
    $inactiveParticipant = User::factory()->create(['is_active' => false]);
    $inactiveParticipant->assignRole($participantRole);
    $exam = Exam::factory()->create();
    $exam->participants()->attach($assignedParticipant->id);

    $this->withoutVite()
        ->actingAs($admin)
        ->get(route('exams.show', $exam))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('exams/Show')
            ->where('exam.participants.0.id', $assignedParticipant->id)
            ->has('availableParticipants', 1)
            ->where('availableParticipants.0.id', $availableParticipant->id),
        );
});

it('rejects inactive participants from new assignments', function () {
    $admin = User::factory()->create();
    $admin->givePermissionTo(
        Permission::findOrCreate('exams.view', 'web'),
        Permission::findOrCreate('exams.edit', 'web'),
    );
    $existingParticipant = User::factory()->create();
    $existingParticipant->assignRole(Role::findOrCreate('Peserta', 'web'));
    $inactiveParticipant = User::factory()->create(['is_active' => false]);
    $inactiveParticipant->assignRole(Role::findOrCreate('Peserta', 'web'));
    $exam = Exam::factory()->create();
    $exam->participants()->attach($existingParticipant->id);

    $response = $this->actingAs($admin)
        ->post(route('exams.participants.store', $exam), [
            'participants' => [$inactiveParticipant->id],
        ]);

    $response->assertSessionHasErrors([
        'participants' => 'Pilih peserta aktif yang memiliki role Peserta.',
    ]);
    $this->assertDatabaseCount('exam_participants', 1);
    $this->assertDatabaseHas('exam_participants', [
        'exam_id' => $exam->id,
        'user_id' => $existingParticipant->id,
    ]);
});

it('forbids users without exam edit permission from adding participants', function () {
    $user = User::factory()->create();
    $exam = Exam::factory()->create();

    $this->actingAs($user)
        ->post(route('exams.participants.store', $exam), [
            'participants' => [User::factory()->create()->id],
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('exam_participants', 0);
});
