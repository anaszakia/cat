<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionAndMenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Create Permissions
        $permissions = [
            'dashboard.view',
            // Access & Roles management
            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',
            // Permissions management
            'permissions.view',
            'permissions.create',
            'permissions.edit',
            'permissions.delete',
            // Menus management
            'menus.view',
            'menus.create',
            'menus.edit',
            'menus.delete',
            // Users management
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
            // CBT management
            'question-packages.view',
            'question-packages.create',
            'question-packages.edit',
            'question-packages.delete',
            'exams.view',
            'exams.create',
            'exams.edit',
            'exams.delete',
            'participant-history.view',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
        }

        // 2. Create Roles
        $superAdminRole = Role::findOrCreate('Super Admin');
        $superAdminRole->syncPermissions(Permission::all());

        $adminRole = Role::findOrCreate('Admin');
        $adminRole->syncPermissions([
            'dashboard.view',
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
            'roles.view',
            'menus.view',
            'question-packages.view',
            'question-packages.create',
            'question-packages.edit',
            'question-packages.delete',
            'exams.view',
            'exams.create',
            'exams.edit',
            'exams.delete',
        ]);

        $userRole = Role::findOrCreate('User');
        $userRole->syncPermissions([
            'dashboard.view',
        ]);

        $participantRole = Role::findOrCreate('Peserta');
        $participantRole->syncPermissions([
            'dashboard.view',
        ]);

        // 3. Create Default Menus
        Menu::query()->withTrashed()->forceDelete();

        // Dashboard
        Menu::create([
            'title' => 'Dashboard',
            'route_or_url' => 'dashboard',
            'icon' => 'LayoutGrid',
            'permission_name' => 'dashboard.view',
            'order' => 1,
            'is_active' => true,
        ]);

        // Master Akses & Pengaturan (Parent)
        $examMenu = Menu::create([
            'title' => 'Ujian CBT',
            'icon' => 'ClipboardList',
            'order' => 2,
            'is_active' => true,
        ]);

        Menu::create([
            'parent_id' => $examMenu->id,
            'title' => 'Paket Soal',
            'route_or_url' => 'question-packages.index',
            'icon' => 'BookOpen',
            'permission_name' => 'question-packages.view',
            'order' => 1,
            'is_active' => true,
        ]);

        Menu::create([
            'parent_id' => $examMenu->id,
            'title' => 'Pengaturan Ujian',
            'route_or_url' => 'exams.index',
            'icon' => 'ClipboardCheck',
            'permission_name' => 'exams.view',
            'order' => 2,
            'is_active' => true,
        ]);

        $this->call(ExamResultsMenuSeeder::class);

        Menu::create([
            'title' => 'Ujian Saya',
            'route_or_url' => 'participant.exams.index',
            'icon' => 'ListChecks',
            'order' => 3,
            'is_active' => true,
        ]);

        $this->call(ParticipantHistorySeeder::class);

        $systemMenu = Menu::create([
            'title' => 'Sistem & Akses',
            'route_or_url' => null,
            'icon' => 'Shield',
            'permission_name' => 'roles.view',
            'order' => 5,
            'is_active' => true,
        ]);

        // Child: Roles
        Menu::create([
            'parent_id' => $systemMenu->id,
            'title' => 'Role & Hak Akses',
            'route_or_url' => 'roles.index',
            'icon' => 'ShieldCheck',
            'permission_name' => 'roles.view',
            'order' => 1,
            'is_active' => true,
        ]);

        Menu::create([
            'parent_id' => $systemMenu->id,
            'title' => 'Pengguna',
            'route_or_url' => 'users.index',
            'icon' => 'Users',
            'permission_name' => 'users.view',
            'order' => 2,
            'is_active' => true,
        ]);

        // Child: Permissions
        Menu::create([
            'parent_id' => $systemMenu->id,
            'title' => 'Permissions',
            'route_or_url' => 'permissions.index',
            'icon' => 'Key',
            'permission_name' => 'permissions.view',
            'order' => 3,
            'is_active' => true,
        ]);

        // Child: Setting Menus
        Menu::create([
            'parent_id' => $systemMenu->id,
            'title' => 'Manajemen Menu',
            'route_or_url' => 'menus.index',
            'icon' => 'Menu',
            'permission_name' => 'menus.view',
            'order' => 4,
            'is_active' => true,
        ]);

        // Assign Super Admin role to the first user if exists
        $firstUser = User::first();
        if ($firstUser) {
            $firstUser->assignRole($superAdminRole);
        }
    }
}
