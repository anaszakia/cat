<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Exam;
use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the application dashboard.
     */
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->hasAnyRole(['Admin', 'Super Admin'])) {
            return Inertia::render('participant/Dashboard', [
                'assignedExamsCount' => Exam::query()
                    ->whereHas('participants', fn ($query) => $query->where('users.id', $user->id))
                    ->count(),
            ]);
        }

        $stats = [
            'total_users' => User::countForDashboard(),
            'total_roles' => Role::countForDashboard(),
            'total_permissions' => Permission::countForDashboard(),
            'total_menus' => Menu::countForDashboard(),
        ];

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'recentUsers' => User::recentForDashboard(),
            'rolesSummary' => Role::dashboardSummary(),
            'recentActivities' => Activity::recentForDashboard(),
        ]);
    }
}
