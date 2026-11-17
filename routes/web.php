<?php

use App\Http\Controllers\AdminSocialMediaController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ContentBriefController;
use App\Http\Controllers\ContentPlanningController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EditorDashboardController;
use App\Http\Controllers\LinkUploadController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\MyTasksController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublishCalendarController;
use App\Http\Controllers\TaskForceController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? auth()->user()->role->value.'.dashboard' : 'login'));
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:30,1')->name('login.store');
});
Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read');
    Route::delete('/notifications/read', [NotificationController::class, 'clearRead'])->name('notifications.clear');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->whereUuid('notification')->name('notifications.mark-read');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->whereUuid('notification')->name('notifications.destroy');

    Route::prefix('/workspace/content-planner')->middleware('role:content-planner')->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('content-planner.dashboard');
        Route::get('/dashboard/export/pdf', [DashboardController::class, 'exportPdf'])->name('content-planner.dashboard.pdf');
        Route::view('/asset-library', 'asset-library.index', [
            'title' => 'Asset Library',
            'page' => 'asset-library',
        ])->name('asset-library.index');
        Route::get('/content-planning', [ContentPlanningController::class, 'index'])->name('content-planning.index');
        Route::get('/content-planning/export/excel', [ContentPlanningController::class, 'exportExcel'])->name('content-planning.export.excel');
        Route::get('/content-planning/export/pdf', [ContentPlanningController::class, 'exportPdf'])->name('content-planning.export.pdf');
        Route::post('/content-planning/import', [ContentPlanningController::class, 'importExcel'])->name('content-planning.import');
        Route::get('/content-planning/template', [ContentPlanningController::class, 'downloadTemplate'])->name('content-planning.template');
        Route::get('/content-planning/create', [ContentPlanningController::class, 'create'])->name('content-planning.create');
        Route::post('/content-planning', [ContentPlanningController::class, 'store'])->name('content-planning.store');
        Route::post('/content-planning/{content}/filmed', [ContentPlanningController::class, 'filmed'])->name('content-planning.filmed');
        Route::post('/content-planning/{content}/cancel', [ContentPlanningController::class, 'cancel'])->name('content-planning.cancel');
        Route::post('/content-planning/{content}/reactivate', [ContentPlanningController::class, 'reactivate'])->name('content-planning.reactivate');
        Route::patch('/content-planning/{content}/priority', [ContentPlanningController::class, 'priority'])->name('content-planning.priority');
        Route::get('/content-planning/{content}', [ContentPlanningController::class, 'show'])->name('content-planning.show');
        Route::get('/content-planning/{content}/edit', [ContentPlanningController::class, 'edit'])->name('content-planning.edit');
        Route::patch('/content-planning/{content}', [ContentPlanningController::class, 'update'])->name('content-planning.update');
        Route::post('/content-planning/{content}/assign', [ContentPlanningController::class, 'assign'])->name('content-planning.assign');
        Route::get('/content-planning/{content}/brief-pdf', [ContentBriefController::class, 'download'])->name('content-planning.brief-pdf');
        Route::get('/review', [ContentPlanningController::class, 'review'])->name('content-planning.review');
        Route::get('/review/{content}', [ContentPlanningController::class, 'reviewShow'])->name('content-planning.review.show');
        Route::post('/review/{content}', [ContentPlanningController::class, 'reviewDecision'])->name('content-planning.review.decision');
    });

    // Publish Calendar routes are accessible to content-planner, admin-social-media, task-force, and super-admin roles
    Route::get('/workspace/publish-calendar', [PublishCalendarController::class, 'index'])
        ->middleware('role:content-planner,admin-social-media,task-force,super-admin')
        ->name('publish-calendar.index');
    Route::get('/workspace/publish-calendar/{content}', [PublishCalendarController::class, 'show'])
        ->middleware('role:super-admin')->name('publish-calendar.show');
    Route::post('/workspace/publish-calendar/{content}/reschedule', [PublishCalendarController::class, 'reschedule'])
        ->middleware('role:content-planner,admin-social-media,task-force,super-admin')
        ->name('publish-calendar.reschedule');

    Route::get('/editor/dashboard/export/pdf', [DashboardController::class, 'exportPdf'])
        ->middleware('role:editor')->name('editor.dashboard.pdf');

    Route::get('/editor/dashboard', [EditorDashboardController::class, 'index'])
        ->middleware('role:editor')->name('editor.dashboard');

    Route::prefix('/workspace/editor')->middleware('role:editor')->group(function (): void {
        Route::get('/dashboard', [EditorDashboardController::class, 'index']);
        Route::get('/my-tasks', [MyTasksController::class, 'index'])->name('my-tasks.index');
        Route::get('/my-tasks/{content}', [MyTasksController::class, 'show'])->name('my-tasks.show');
        Route::get('/my-tasks/{content}/edit', [MyTasksController::class, 'edit'])->name('my-tasks.edit');
        Route::patch('/my-tasks/{content}', [MyTasksController::class, 'update'])->name('my-tasks.update');
        Route::post('/my-tasks/{content}/submit-review', [MyTasksController::class, 'submitReview'])->name('my-tasks.submit-review');
        Route::get('/my-tasks/{content}/brief-pdf', [ContentBriefController::class, 'download'])->name('my-tasks.brief-pdf');
    });

    Route::prefix('/workspace/admin-social-media')->middleware('role:admin-social-media')->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin-social-media.dashboard');
        Route::get('/dashboard/export/pdf', [DashboardController::class, 'exportPdf'])->name('admin-social-media.dashboard.pdf');
        Route::get('/publication', [AdminSocialMediaController::class, 'index'])->name('admin-social-media.index');
        Route::get('/publication/{content}', [AdminSocialMediaController::class, 'show'])->name('admin-social-media.show');
        Route::post('/publication/{content}/link-upload', [LinkUploadController::class, 'store'])->name('link-upload.store');
        Route::patch('/publication/{content}/link-upload/{linkUpload}', [LinkUploadController::class, 'update'])->name('link-upload.update');
        Route::delete('/publication/{content}/link-upload/{linkUpload}', [LinkUploadController::class, 'destroy'])->name('link-upload.destroy');
    });

    Route::prefix('/workspace/task-force')->middleware('role:task-force')->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('task-force.dashboard');
        Route::get('/finished-content', [TaskForceController::class, 'index'])->name('task-force.index');
        Route::get('/finished-content/create', [TaskForceController::class, 'create'])->name('task-force.create');
        Route::post('/finished-content', [TaskForceController::class, 'store'])->name('task-force.store');
        Route::get('/finished-content/{content}', [TaskForceController::class, 'show'])->name('task-force.show');
    });

    Route::prefix('/workspace/super-admin')->middleware('role:super-admin')->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('super-admin.dashboard');
        Route::get('/dashboard/export/pdf', [DashboardController::class, 'exportPdf'])->name('super-admin.dashboard.pdf');
        Route::get('/dashboard/chart-detail', [DashboardController::class, 'chartDetail'])->name('dashboard.chart-detail');
        Route::get('/content-planning/{content}', [ContentPlanningController::class, 'show'])->name('super-admin.content-planning.show');
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::get('/users/{user}', [UserManagementController::class, 'show'])->name('users.show');
        Route::get('/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
        Route::patch('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');

        Route::get('/master-data', [MasterDataController::class, 'index'])->name('master-data.index');
        Route::get('/master-data/{category}/create', [MasterDataController::class, 'create'])->whereIn('category', ['content-types', 'content-pillars', 'talents', 'platforms'])->name('master-data.create');
        Route::post('/master-data/{category}', [MasterDataController::class, 'store'])->whereIn('category', ['content-types', 'content-pillars', 'talents', 'platforms'])->name('master-data.store');
        Route::get('/master-data/{category}/{record}/edit', [MasterDataController::class, 'edit'])->whereIn('category', ['content-types', 'content-pillars', 'talents', 'platforms'])->name('master-data.edit');
        Route::patch('/master-data/{category}/{record}', [MasterDataController::class, 'update'])->whereIn('category', ['content-types', 'content-pillars', 'talents', 'platforms'])->name('master-data.update');
        Route::delete('/master-data/{category}/{record}', [MasterDataController::class, 'destroy'])->whereIn('category', ['content-types', 'content-pillars', 'talents', 'platforms'])->name('master-data.destroy');
    });

    Route::get('/workspace/{role}/{page?}', WorkspaceController::class)->middleware('role')->name('workspace');
});
