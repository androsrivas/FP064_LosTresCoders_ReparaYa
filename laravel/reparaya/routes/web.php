<?php
declare(strict_types=1);

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Technician\AgendaController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\SpecialityController;
use App\Http\Controllers\Admin\TechnicianController;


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

    Route::prefix('perfil')->name('profile.')->controller(ProfileController::class)->group(function (): void {
        Route::get('/', 'show')->name('show');
        Route::get('/editar', 'edit')->name('edit');
        Route::put('/', 'update')->name('update');
        Route::put('/password', 'updatePassword')->name('password');
    });

    // CRUD de incidencias (compartido por particular y gestora)
    Route::middleware('role:particular,gestora')->group(function (): void {
        Route::resource('incidencias', IncidentController::class)
            ->only(['store', 'show'])
            ->names('incidents')
            ->parameters(['incidencias' => 'incident']);
        
        Route::patch('/incidencias/{incident}/cancelar', [IncidentController::class, 'cancel'])
            ->name('incidents.cancel');
    });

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
    
    // Paneles por rol (provisionales: B y C añadirán sus rutas)
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::view('/', 'dashboard')->name('home');

        Route::resource('especialidades', SpecialityController::class)
            ->names('specialities')
            ->parameters(['especialidades' => 'speciality'])
            ->except(['show']);

        Route::resource('tecnicos', TechnicianController::class)
            ->names('technicians')
            ->parameters(['tecnicos' => 'technician'])
            ->except(['show']);
            
        // CRUD de usuarios (solo admin y particular; técnicos y gestoras tienen su propio CRUD)
        Route::resource('usuarios', UserController::class)
            ->except(['show'])
            ->names('users')
            ->parameters(['usuarios' => 'user']);

        Route::patch('/usuarios/{user}/restaurar', [UserController::class, 'restore'])
            ->withTrashed()
            ->name('users.restore');

        // Gestión de incidencias por el administrador
        Route::patch('/incidencias/{incident}/asignar-tecnico', [IncidentController::class, 'assignTechnician'])
            ->name('incidents.assign-technician');
        Route::patch('/incidencias/{incident}', [IncidentController::class, 'updateByAdmin'])
            ->name('incidents.update');
        Route::patch('/incidencias/{incident}/cancelar', [IncidentController::class, 'cancelByAdmin'])
            ->name('incidents.cancel');
    });
    
    // Panel y acciones del técnico
    Route::middleware('role:tecnico')->prefix('tecnico')->name('technician.')->group(function (): void {
        Route::get('/', [AgendaController::class, 'index'])->name('home');
    });

    Route::middleware('role:tecnico')->group(function (): void {
        Route::patch('/incidencias/{incident}/estado', [IncidentController::class, 'advanceStatus'])
            ->name('incidents.advance-status');
    });
    
});
