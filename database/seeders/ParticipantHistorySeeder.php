<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class ParticipantHistorySeeder extends Seeder
{
    public function run(): void
    {
        $permission = Permission::findOrCreate('participant-history.view', 'web');
        $participantRole = Role::findOrCreate('Peserta', 'web');
        $participantRole->givePermissionTo($permission);

        Menu::query()->updateOrCreate(
            ['route_or_url' => 'participant.history.index'],
            [
                'title' => 'Riwayat Ujian',
                'icon' => 'History',
                'permission_name' => $permission->name,
                'order' => 4,
                'is_active' => true,
            ],
        );
    }
}
