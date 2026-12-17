<?php

use App\Http\Controllers\AccountPasswordController;
use App\Http\Controllers\Auth\YasraAuthController;
use App\Http\Controllers\Auth\YasraPasswordResetController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientReminderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\FieldReportController;
use App\Http\Controllers\GeneralNoteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\RoleManagementController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware('nocache')->group(function () {
    Route::get('/login', [YasraAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [YasraAuthController::class, 'login'])->name('login.attempt');

    Route::get('/forgot-password', [YasraPasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [YasraPasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [YasraPasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [YasraPasswordResetController::class, 'reset'])->name('password.store');
});

Route::middleware(['auth', 'active', 'nocache'])->group(function () {
    Route::post('/logout', [YasraAuthController::class, 'logout'])->name('logout');

    Route::get('/account/password', [AccountPasswordController::class, 'edit'])->name('account.password.edit');
    Route::put('/account/password', [AccountPasswordController::class, 'update'])->name('account.password.update');

    Route::get('/', [DashboardController::class, 'index'])
        ->middleware('can:view dashboard')
        ->name('home');

    Route::prefix('clients')->name('clients.')->middleware('can:manage clients')->group(function () {
        Route::get('/', [ClientController::class, 'index'])->name('index');
        Route::get('/export', [ClientController::class, 'export'])
            ->middleware('role:Admin')
            ->name('export');
        Route::get('/create', [ClientController::class, 'create'])->name('create');
        Route::post('/', [ClientController::class, 'store'])->name('store');
        Route::get('/{client}', [ClientController::class, 'show'])->name('show');
        Route::get('/{client}/edit', [ClientController::class, 'edit'])->name('edit');
        Route::put('/{client}', [ClientController::class, 'update'])->name('update');
        Route::post('/{client}/reminders', [ClientReminderController::class, 'store'])->name('reminders.store');
        Route::patch('/{client}/toggle-status', [ClientController::class, 'toggleStatus'])
            ->middleware('can:deactivate clients')
            ->name('toggle-status');
        Route::delete('/{client}', [ClientController::class, 'destroy'])
            ->middleware('role:Admin')
            ->name('destroy');
    });

    Route::patch('/reminders/{reminder}/done', [ClientReminderController::class, 'markDone'])
        ->middleware('can:manage clients')
        ->name('reminders.done');

    Route::prefix('employees')->name('employees.')->middleware('can:manage employees')->group(function () {
        Route::get('/', [EmployeeController::class, 'index'])->name('index');
        Route::get('/{employee}', [EmployeeController::class, 'show'])->name('show');
        Route::delete('/{employee}', [EmployeeController::class, 'destroy'])
            ->middleware('role:Admin')
            ->name('destroy');
    });

    Route::prefix('reports')->name('reports.')->middleware('can:view reports')->group(function () {
        Route::get('/', [FieldReportController::class, 'index'])->name('index');
        Route::get('/calendar', [FieldReportController::class, 'calendar'])->name('calendar');
        Route::get('/create', [FieldReportController::class, 'create'])
            ->middleware('can:create reports')
            ->name('create');
        Route::post('/', [FieldReportController::class, 'store'])
            ->middleware('can:create reports')
            ->name('store');
        Route::get('/{report}', [FieldReportController::class, 'show'])->name('show');
        Route::post('/{report}/meetings', [FieldReportController::class, 'addMeeting'])
            ->middleware('can:create reports')
            ->name('meetings.store');
        Route::get('/{report}/edit', [FieldReportController::class, 'edit'])
            ->middleware('can:create reports')
            ->name('edit');
        Route::put('/{report}', [FieldReportController::class, 'update'])
            ->middleware('can:create reports')
            ->name('update');
        Route::patch('/{report}/validate', [FieldReportController::class, 'validateReport'])
            ->middleware('can:validate reports')
            ->name('validate');
        Route::patch('/{report}/correction', [FieldReportController::class, 'requestCorrection'])
            ->middleware('can:validate reports')
            ->name('correction');
        Route::get('/{report}/pdf-preview', [FieldReportController::class, 'pdfPreview'])
            ->middleware('role:Admin')
            ->name('pdf.preview');
        Route::match(['get', 'post'], '/{report}/pdf', [FieldReportController::class, 'exportPdf'])->name('pdf');
        Route::post('/{report}/pdf-download', [FieldReportController::class, 'exportPdf'])
            ->middleware('role:Admin')
            ->name('pdf.download');
    });

    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->name('notifications.read');

    Route::prefix('notes')->name('notes.')->group(function () {
        Route::get('/', [GeneralNoteController::class, 'index'])->name('index');
        Route::post('/', [GeneralNoteController::class, 'store'])
            ->middleware('role:Admin')
            ->name('store');
        Route::patch('/{note}/read', [GeneralNoteController::class, 'markRead'])->name('read');
    });

    Route::prefix('users')->name('users.')->middleware('can:manage users')->group(function () {
        Route::get('/', [UserManagementController::class, 'index'])->name('index');
        Route::get('/create', [UserManagementController::class, 'create'])->name('create');
        Route::post('/', [UserManagementController::class, 'store'])->name('store');
        Route::get('/{user}/edit', [UserManagementController::class, 'edit'])->name('edit');
        Route::put('/{user}', [UserManagementController::class, 'update'])->name('update');
        Route::patch('/{user}/toggle-status', [UserManagementController::class, 'toggleStatus'])->name('toggle-status');
        Route::patch('/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('reset-password');
        Route::delete('/{user}', [UserManagementController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/restore', [UserManagementController::class, 'restore'])->name('restore');
    });

    Route::prefix('roles')->name('roles.')->middleware('role:Admin')->group(function () {
        Route::get('/', [RoleManagementController::class, 'index'])->name('index');
        Route::get('/create', [RoleManagementController::class, 'create'])->name('create');
        Route::post('/', [RoleManagementController::class, 'store'])->name('store');
        Route::get('/{role}/edit', [RoleManagementController::class, 'edit'])->name('edit');
        Route::put('/{role}', [RoleManagementController::class, 'update'])->name('update');
    });
});
