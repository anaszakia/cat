<?php

use App\Models\Role;
use Database\Seeders\RolePermissionAndMenuSeeder;

it('adds the exam history menu and grants it to participants', function () {
    $this->seed(RolePermissionAndMenuSeeder::class);

    $participantRole = Role::findByName('Peserta', 'web');

    expect($participantRole->hasPermissionTo('participant-history.view'))->toBeTrue();

    $this->assertDatabaseHas('menus', [
        'title' => 'Riwayat Ujian',
        'route_or_url' => 'participant.history.index',
        'permission_name' => 'participant-history.view',
        'is_active' => true,
    ]);
});
