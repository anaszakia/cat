<?php

use App\Models\Exam;
use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('renders dashboard statistics and summaries from models', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('Admin', 'web'));
    Role::create(['name' => 'Dashboard Role', 'guard_name' => 'web']);
    Permission::create(['name' => 'dashboard.test', 'guard_name' => 'web']);
    Menu::create(['title' => 'Dashboard Menu', 'order' => 1]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('stats.total_users', 1)
            ->where('stats.total_roles', 2)
            ->where('stats.total_permissions', 1)
            ->where('stats.total_menus', 1)
            ->has('recentUsers', 1)
            ->has('rolesSummary', 2)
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
