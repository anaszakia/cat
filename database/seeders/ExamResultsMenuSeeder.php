<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class ExamResultsMenuSeeder extends Seeder
{
    public function run(): void
    {
        $permission = Permission::findOrCreate('exams.view', 'web');
        Role::findOrCreate('Admin', 'web')->givePermissionTo($permission);
        $examMenu = Menu::query()
            ->whereNull('parent_id')
            ->where('title', 'Ujian CBT')
            ->firstOrFail();

        Menu::query()->updateOrCreate(
            ['route_or_url' => 'exam-results.index'],
            [
                'parent_id' => $examMenu->id,
                'title' => 'Hasil Ujian',
                'icon' => 'ChartNoAxesColumnIncreasing',
                'permission_name' => $permission->name,
                'order' => 3,
                'is_active' => true,
            ],
        );
    }
}
