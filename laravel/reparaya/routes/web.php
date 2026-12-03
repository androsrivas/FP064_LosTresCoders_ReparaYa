<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\SpecialityController;
use App\Http\Controllers\Admin\TechnicianController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Technician\AgendaController;
use App\Http\Controllers\Admin\CommunityController as AdminCommunityController;
use App\Http\Controllers\Admin\ManagementCompanyController;
use App\Http\Controllers\Admin\PanelController;
use App\Http\Controllers\Admin\ZoneController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Sólo visitantes (un usuario autenticado es redirigido a su panel)
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
    Route::get('/registro', [RegisterController::class, 'create'])->name('register');
    Route::post('/registro', [RegisterController::class, 'store']);
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Mis Gestiones / Perfil (accesible para todos los roles autenticados)
    Route::prefix('perfil')->name('profile.')->controller(ProfileController::class)->group(function (): void {
        Route::get('/', 'show')->name('show');
        Route::put('/', 'update')->name('update');
        Route::put('/password', 'updatePassword')->name('password');
    });

    // Incidencias desde Mis Gestiones (autorización controlada por IncidentPolicy)
    Route::resource('incidencias', IncidentController::class)
        ->only(['store', 'show'])
        ->names('incidents')
        ->parameters(['incidencias' => 'incident']);

    Route::patch('/incidencias/{incident}/cancelar', [IncidentController::class, 'cancel'])
        ->name('incidents.cancel');

    // Foro / comentarios de incidencia (autorización controlada por IncidentPolicy::comment)
    Route::post('/incidencias/{incident}/comentarios', [IncidentController::class, 'storeComment'])
        ->name('incidents.comments.store');

    // CRUD de comunidades (solo gestora)
    Route::middleware('role:gestora')->group(function (): void {
        Route::resource('comunidades', CommunityController::class)
            ->only(['store', 'update', 'destroy'])
            ->names('communities')
            ->parameters(['comunidades' => 'community']);
    });

    // Agenda compartida (técnico ve las suyas; admin ve todas)
    Route::middleware('role:tecnico,admin')->prefix('tecnico')->name('technician.')->group(function (): void {
        Route::get('/', [AgendaController::class, 'index'])->name('home');
    });

    // Avance operativo de estado en obra (solo técnico asignado)
    Route::middleware('role:tecnico')->group(function (): void {
        Route::patch('/incidencias/{incident}/estado', [IncidentController::class, 'advanceStatus'])
            ->name('incidents.advance-status');
    });

    // Administración
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/', PanelController::class)->name('home');

        Route::resource('gestoras', ManagementCompanyController::class)
            ->only(['store', 'update', 'destroy'])
            ->names('companies')
            ->parameters(['gestoras' => 'company']);
        
        Route::patch('/gestoras/{company}/restaurar', [ManagementCompanyController::class, 'restore'])
            ->withTrashed()
            ->name('companies.restore');

        Route::resource('zonas', ZoneController::class)
            ->only(['store', 'update', 'destroy'])
            ->names('zones')
            ->parameters(['zonas' => 'zone']);

        Route::resource('comunidades', AdminCommunityController::class)
            ->only(['store', 'update', 'destroy'])
            ->names('communities')
            ->parameters(['comunidades' => 'community']);

        Route::resource('especialidades', SpecialityController::class)
            ->only(['store', 'update', 'destroy'])
            ->names('specialities')
            ->parameters(['especialidades' => 'speciality']);

        Route::resource('tecnicos', TechnicianController::class)
            ->only(['store', 'update', 'destroy'])
            ->names('technicians')
            ->parameters(['tecnicos' => 'technician']);

        Route::patch('/tecnicos/{technician}/restaurar', [TechnicianController::class, 'restore'])
            ->withTrashed()
            ->name('technicians.restore');

        Route::resource('usuarios', UserController::class)
            ->only(['store', 'update', 'destroy'])
            ->names('users')
            ->parameters(['usuarios' => 'user']);

        Route::patch('/usuarios/{user}/restaurar', [UserController::class, 'restore'])
            ->withTrashed()
            ->name('users.restore');

        // Gestión administrativa de incidencias
        Route::patch('/incidencias/{incident}/asignar-tecnico', [IncidentController::class, 'assignTechnician'])
            ->name('incidents.assign-technician');
        Route::patch('/incidencias/{incident}', [IncidentController::class, 'updateByAdmin'])
            ->name('incidents.update');
        Route::patch('/incidencias/{incident}/cancelar', [IncidentController::class, 'cancelByAdmin'])
            ->name('incidents.cancel');
    });
});