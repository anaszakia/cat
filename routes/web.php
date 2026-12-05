<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExamResultController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ParticipantAttemptController;
use App\Http\Controllers\ParticipantExamController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\QuestionPackageController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(config('fortify.email_verification_required') ? ['auth', 'verified'] : ['auth'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // CBT administration
    Route::middleware('permission:question-packages.view')->group(function () {
        Route::get('question-packages', [QuestionPackageController::class, 'index'])->name('question-packages.index');
        Route::get('question-packages/questions/template', [QuestionController::class, 'downloadTemplate'])->name('question-packages.questions.template');
        Route::get('question-packages/{questionPackage}', [QuestionPackageController::class, 'show'])->name('question-packages.show');
        Route::post('question-packages', [QuestionPackageController::class, 'store'])->name('question-packages.store')->middleware('permission:question-packages.create');
        Route::put('question-packages/{questionPackage}', [QuestionPackageController::class, 'update'])->name('question-packages.update')->middleware('permission:question-packages.edit');
        Route::delete('question-packages/{questionPackage}', [QuestionPackageController::class, 'destroy'])->name('question-packages.destroy')->middleware('permission:question-packages.delete');
        Route::post('question-packages/{questionPackage}/questions/import', [QuestionController::class, 'importExcel'])->name('question-packages.questions.import')->middleware(['permission:question-packages.create', 'throttle:10,1']);
        Route::post('question-packages/{questionPackage}/questions', [QuestionController::class, 'store'])->name('question-packages.questions.store')->middleware('permission:question-packages.create');
        Route::put('question-packages/{questionPackage}/questions/{question}', [QuestionController::class, 'update'])->scopeBindings()->name('question-packages.questions.update')->middleware('permission:question-packages.edit');
        Route::delete('question-packages/{questionPackage}/questions/{question}', [QuestionController::class, 'destroy'])->scopeBindings()->name('question-packages.questions.destroy')->middleware('permission:question-packages.delete');
    });

    Route::middleware('permission:exams.view')->group(function () {
        Route::get('exams', [ExamController::class, 'index'])->name('exams.index');
        Route::get('exams/{exam}', [ExamController::class, 'show'])->name('exams.show');
        Route::get('exam-results', [ExamResultController::class, 'index'])->name('exam-results.index');
        Route::get('exam-results/{exam}', [ExamResultController::class, 'show'])->name('exam-results.show');
        Route::post('exams', [ExamController::class, 'store'])->name('exams.store')->middleware(['permission:exams.create', 'throttle:15,1']);
        Route::put('exams/{exam}', [ExamController::class, 'update'])->name('exams.update')->middleware(['permission:exams.edit', 'throttle:15,1']);
        Route::post('exams/{exam}/participants', [ExamController::class, 'addParticipants'])->name('exams.participants.store')->middleware(['permission:exams.edit', 'throttle:15,1']);
        Route::delete('exams/{exam}', [ExamController::class, 'destroy'])->name('exams.destroy')->middleware('permission:exams.delete');
    });

    // Participant CBT flow; ownership and assignment are enforced in the controllers.
    Route::get('participant/exams', [ParticipantExamController::class, 'index'])->name('participant.exams.index');
    Route::get('participant/exams/{exam}', [ParticipantExamController::class, 'show'])->name('participant.exams.show');
    Route::post('participant/exams/{exam}/attempts', [ParticipantExamController::class, 'start'])->name('participant.exams.start')->middleware('throttle:10,1');
    Route::get('participant/attempts/{attempt}', [ParticipantAttemptController::class, 'show'])->name('participant.attempts.show');
    Route::post('participant/attempts/{attempt}/answers', [ParticipantAttemptController::class, 'updateAnswers'])->name('participant.attempts.answers.update')->middleware('throttle:120,1');
    Route::post('participant/attempts/{attempt}/submit', [ParticipantAttemptController::class, 'submit'])->name('participant.attempts.submit')->middleware('throttle:10,1');
    Route::middleware('permission:participant-history.view')->group(function () {
        Route::get('participant/exam-history', [ParticipantAttemptController::class, 'history'])->name('participant.history.index');
        Route::get('participant/attempts/{attempt}/review', [ParticipantAttemptController::class, 'review'])->name('participant.attempts.review');
    });

    // Users management
    Route::middleware('permission:users.view')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('users', [UserController::class, 'store'])->name('users.store')->middleware(['permission:users.create', 'throttle:15,1']);
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update')->middleware(['permission:users.edit', 'throttle:15,1']);
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy')->middleware('permission:users.delete');
    });

    // Roles management
    Route::middleware('permission:roles.view')->group(function () {
        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store')->middleware(['permission:roles.create', 'throttle:15,1']);
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update')->middleware(['permission:roles.edit', 'throttle:15,1']);
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy')->middleware('permission:roles.delete');
    });

    // Permissions management
    Route::middleware('permission:permissions.view')->group(function () {
        Route::get('permissions', [PermissionController::class, 'index'])->name('permissions.index');
        Route::post('permissions', [PermissionController::class, 'store'])->name('permissions.store')->middleware('permission:permissions.create');
        Route::put('permissions/{permission}', [PermissionController::class, 'update'])->name('permissions.update')->middleware('permission:permissions.edit');
        Route::delete('permissions/{permission}', [PermissionController::class, 'destroy'])->name('permissions.destroy')->middleware('permission:permissions.delete');
    });

    // Activity Logs
    Route::middleware('permission:activities.view')->group(function () {
        Route::get('activities', [ActivityLogController::class, 'index'])->name('activities.index');
    });

    // Menus management
    Route::middleware('permission:menus.view')->group(function () {
        Route::get('menus', [MenuController::class, 'index'])->name('menus.index');
        Route::post('menus', [MenuController::class, 'store'])->name('menus.store')->middleware('permission:menus.create');
        Route::put('menus/{menu}', [MenuController::class, 'update'])->name('menus.update')->middleware('permission:menus.edit');
        Route::delete('menus/{menu}', [MenuController::class, 'destroy'])->name('menus.destroy')->middleware('permission:menus.delete');
    });
});

require __DIR__.'/settings.php';
