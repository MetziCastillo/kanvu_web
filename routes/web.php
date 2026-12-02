<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BossDetailsController;
use App\Http\Controllers\DashboardDataController;
use App\Http\Controllers\GroupSessionsController;
use App\Http\Controllers\MedicalManagementController;
use App\Http\Controllers\PsychologyManagementController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Http\Request;
use App\Http\Controllers\Auth\PasswordRecoveryController;
use App\Http\Controllers\Api\MobilePasswordController;
use App\Http\Controllers\CareerController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\MedicalRecordsController;
use App\Http\Controllers\SchoolGroupController;
use App\Http\Controllers\SchoolYearController;
use App\Http\Controllers\UserNotificationSettingController;
use App\Models\SchoolYear;

Route::get('/', function () {
    return Inertia::render('auth/Login');
})->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.authenticate');

Route::get('/reset-password/{token}', [
    MobilePasswordController::class,
    'showResetForm'
])->name('password.reset');

Route::post('/reset-password', [
    MobilePasswordController::class,
    'resetPassword'
])->middleware('throttle:5,1')
    ->name('password.update');

//forgot password
Route::post('/password/send-code', [PasswordRecoveryController::class, 'sendCode'])
    ->middleware('throttle:5,1')
    ->name('recovery.send');

Route::post('/password/verify-code', [PasswordRecoveryController::class, 'verifyCode'])
    ->name('recovery.verify');

Route::post('/password/reset', [PasswordRecoveryController::class, 'resetPassword'])
    ->name('recovery.reset');

Route::middleware('auth')->group(function () {

    Route::get('/dashboard', function () {
        $user = Auth::user();

        return match ((int) $user->role?->id) {
            1 => redirect()->route('dashboard.admin'),
            2 => redirect()->route('dashboard.boss'),
            3 => redirect()->route('dashboard.boss'),
            4 => redirect()->route('dashboard.nurse'),
            5 => redirect()->route('dashboard.psychologist'),
            default => abort(403, 'No tienes un rol válido asignado.'),
        };
    })->name('dashboard');

    // ── Dashboards apuntando al Controlador ──────────────────────

    Route::get('/dashboard/admin', [DashboardDataController::class, 'informationUsers'])
        ->name('dashboard.admin');

    Route::get('/dashboard/nurse', [DashboardDataController::class, 'informationNurse'])
        ->name('dashboard.nurse');

    Route::get('/dashboard/boss', [DashboardDataController::class, 'informationBoss'])
        ->name('dashboard.boss');

    Route::get('/dashboard/psychologist', [DashboardDataController::class, 'informationPsychologist'])
        ->name('dashboard.psychologist');

    // ── User management ──────────────────────────────────────────

    Route::get('/user_management/Dashboard_um', [UserManagementController::class, 'index'])
        ->name('Dashboard_um');

    Route::post('/users', [UserController::class, 'store'])
        ->name('users.store');

    Route::put('/users/{user}', [UserController::class, 'update'])
        ->name('users.update');

    Route::patch('/users/{user}/status', [UserController::class, 'updateStatus'])
        ->name('users.update-status');

    Route::get('/groups/by-career/{career}', [UserManagementController::class, 'groupsByCareer'])
        ->name('groups.byCareer');

    // ── Medical management ──────────────────────────────────────────

    Route::get('/appointments/Medical', [MedicalManagementController::class, 'index'])
        ->name('Medical');


    Route::get('/medical-records', [MedicalRecordsController::class, 'index'])
        ->name('medical.records');

    //Details medical appointments
    Route::get('/appointments/{type}/{appointment}', [MedicalManagementController::class, 'detailsAppointment'])
        ->name('appointments.details');

    Route::get('/students/by-matricula/{matricula}', [MedicalManagementController::class, 'searchStudent'])
        ->name('students.by-matricula');

    Route::post('/appointments/medical', [MedicalManagementController::class, 'store'])
        ->name('appointments.medical.store');

    //Details medical appointments
    Route::get('/appointments/{type}/{appointment}', [MedicalManagementController::class, 'detailsAppointment'])
        ->name('appointments.details');

    // Detalle
    Route::get('/boss/employees/{employee_id}/detail', [BossDetailsController::class, 'showEmployee'])
        ->name('employee.details');

    // Guardar carreras
    Route::post('/boss/employees/{employee_id}/careers', [BossDetailsController::class, 'updateCareers'])
        ->name('employee.careers');

    // Guardar horario
    Route::post('/boss/employees/{employee_id}/schedule', [BossDetailsController::class, 'updateSchedule'])
        ->name('employee.schedule');

    //appointments psychology
    Route::put('/psychology/appointments/{id}/accept', [PsychologyManagementController::class, 'accept'])
        ->name('psychology.appointments.accept');

    Route::put('/psychology/appointments/{id}/reschedule', [PsychologyManagementController::class, 'reschedule'])
        ->name('psychology.appointments.reschedule');

    Route::get('psychology/agenda', [PsychologyManagementController::class, 'allAppointments'])
        ->name('psychology.agenda');

    //sessions dashboard
    Route::get('/sessions/Sessions_dashboard', [GroupSessionsController::class, 'index'])
        ->name('boss.sessions');

    Route::post('/sessions/Sessions_dashboard', [GroupSessionsController::class, 'store'])
        ->name('group-sessions.store');

    Route::patch('/sessions/{groupSession}/cancel', [GroupSessionsController::class, 'cancel'])
        ->name('group-sessions.cancel');

    //configuration profile

    Route::get('/configuration/Configuration', function () {
        return Inertia::render('configuration/Configuration');
    })->name('Configuration');

    Route::get('/configuration/notifications', [UserNotificationSettingController::class, 'index'])
        ->name('configuration.notifications');

    Route::put('/configuration/notifications/{key}', [UserNotificationSettingController::class, 'update'])
        ->name('configuration.notificationsPut');

    //create a new password
    Route::post('/password/change', [PasswordRecoveryController::class, 'changePassword'])
        ->middleware('throttle:5,1')
        ->name('password.change');

    //catalogs

    Route::get('/catalogs/Catalogs', [CatalogController::class, 'index'])
        ->name('configuration.Catalogs');

    Route::post('/catalogs/careers', [CareerController::class, 'store'])
        ->name('catalogs.careers.store');

    Route::put('/catalogs/careers/{career}', [CareerController::class, 'update'])
        ->name('catalogs.careers.update');

    Route::post('/catalogs/school-years', [SchoolYearController::class, 'store'])
        ->name('catalogs.years.store');

    Route::post('/catalogs/school-groups', [SchoolGroupController::class, 'store'])
        ->name('catalogs.groups.store');



    //notifications

    Route::post('/notifications/read-all', function () {
        Auth::user()->notifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back(); // Inertia recarga los props compartidos
    })->name('notifications.read-all');

    Route::post('/notifications/{id}/read', function ($id) {
        $notification = Auth::user()->notifications()->findOrFail($id);
        $notification->markAsRead();
        return back(); // Inertia recarga los props compartidos
    })->name('notifications.read');

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');
});
