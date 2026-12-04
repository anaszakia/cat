<?php

use App\Models\Menu;
use App\Models\Role;
use Database\Seeders\ExamResultsMenuSeeder;
use Database\Seeders\RolePermissionAndMenuSeeder;

it('adds an authorized results menu without deleting other menus', function () {
    Menu::query()->create([
        'title' => 'Ujian CBT',
        'icon' => 'ClipboardList',
        'order' => 2,
        'is_active' => true,
    ]);
    $existingMenu = Menu::query()->create([
        'title' => 'Pengaturan Ujian',
        'route_or_url' => 'exams.index',
        'icon' => 'ClipboardCheck',
        'permission_name' => 'exams.view',
        'order' => 2,
        'is_active' => true,
    ]);

    $this->seed(ExamResultsMenuSeeder::class);
    $this->seed(ExamResultsMenuSeeder::class);

    expect(Role::findByName('Admin', 'web')->hasPermissionTo('exams.view'))->toBeTrue();
    $this->assertModelExists($existingMenu);
    $this->assertDatabaseHas('menus', [
        'title' => 'Hasil Ujian',
        'route_or_url' => 'exam-results.index',
        'permission_name' => 'exams.view',
        'is_active' => true,
    ]);
    $this->assertDatabaseCount('menus', 3);
});

it('includes the results menu in the regular menu seeder', function () {
    $this->seed(RolePermissionAndMenuSeeder::class);

    $this->assertDatabaseHas('menus', [
        'title' => 'Hasil Ujian',
        'route_or_url' => 'exam-results.index',
        'permission_name' => 'exams.view',
        'is_active' => true,
    ]);
});
