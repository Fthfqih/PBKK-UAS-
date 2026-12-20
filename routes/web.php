<?php

use App\Http\Controllers\AssistantDashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\AssistantRegistrationController;
use App\Http\Controllers\CoordinatorAssistantController;
use App\Http\Controllers\CoordinatorDashboardController;
use App\Http\Controllers\CoordinatorJadwalController;
use App\Http\Controllers\CoordinatorPermintaanTukarController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\LaboratoriumController;
use App\Http\Controllers\PermintaanTukarController;
use App\Http\Controllers\PraktikumController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return redirect()->route(
        auth()->user()->role === 'coordinator'
            ? 'coordinator.dashboard'
            : 'assistant.dashboard',
    );
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
    Route::get('/register', [AssistantRegistrationController::class, 'create'])
        ->name('register');
    Route::post('/register', [AssistantRegistrationController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('register.store');
});

Route::post('/logout', LogoutController::class)
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:coordinator'])->group(function () {
    Route::get('/coordinator/dashboard', CoordinatorDashboardController::class)
        ->name('coordinator.dashboard');
    Route::get('/coordinator/asisten/persetujuan', [CoordinatorAssistantController::class, 'index'])
        ->name('coordinator.assistants.index');
    Route::get('/coordinator/asisten/create', [CoordinatorAssistantController::class, 'create'])
        ->name('coordinator.assistants.create');
    Route::post('/coordinator/asisten', [CoordinatorAssistantController::class, 'store'])
        ->name('coordinator.assistants.store');
    Route::patch('/coordinator/asisten/{assistant}/setujui', [CoordinatorAssistantController::class, 'approve'])
        ->name('coordinator.assistants.approve');
    Route::resource('coordinator/praktikums', PraktikumController::class)
        ->except(['show']);
    Route::resource('coordinator/laboratoriums', LaboratoriumController::class)
        ->except(['show']);
    Route::get('/coordinator/jadwals', [CoordinatorJadwalController::class, 'index'])
        ->name('coordinator.jadwals.index');
    Route::get('/coordinator/pertukaran-shift', [CoordinatorPermintaanTukarController::class, 'index'])
        ->name('coordinator.swap-requests.index');
    Route::get('/coordinator/pertukaran-shift/{permintaanTukar}', [CoordinatorPermintaanTukarController::class, 'show'])
        ->name('coordinator.swap-requests.show');
    Route::post('/coordinator/pertukaran-shift/{permintaanTukar}/keputusan', [CoordinatorPermintaanTukarController::class, 'decide'])
        ->name('coordinator.swap-requests.decide');
});

Route::middleware(['auth', 'role:assistant'])->group(function () {
    Route::get('/assistant/dashboard', AssistantDashboardController::class)
        ->name('assistant.dashboard');
    Route::get('/assistant/jadwals', [JadwalController::class, 'index'])
        ->name('assistant.jadwals.index');
    Route::get('/assistant/jadwals/create', [JadwalController::class, 'create'])
        ->name('assistant.jadwals.create');
    Route::get('/assistant/jadwals/laboratoriums', [JadwalController::class, 'laboratoriums'])
        ->name('assistant.jadwals.laboratoriums');
    Route::post('/assistant/jadwals', [JadwalController::class, 'store'])
        ->name('assistant.jadwals.store');
    Route::get('/assistant/jadwals/availability', [JadwalController::class, 'availability'])
        ->name('assistant.jadwals.availability');
    Route::delete('/assistant/jadwals/{jadwal}', [JadwalController::class, 'destroy'])
        ->name('assistant.jadwals.destroy');
    Route::get('/assistant/pertukaran-shift', [PermintaanTukarController::class, 'index'])
        ->name('assistant.swap-requests.index');
    Route::post('/assistant/pertukaran-shift', [PermintaanTukarController::class, 'store'])
        ->name('assistant.swap-requests.store');
    Route::post('/assistant/pertukaran-shift/{permintaanTukar}/setujui', [PermintaanTukarController::class, 'approve'])
        ->name('assistant.swap-requests.approve');
    Route::post('/assistant/pertukaran-shift/{permintaanTukar}/tolak', [PermintaanTukarController::class, 'reject'])
        ->name('assistant.swap-requests.reject');
    Route::post('/assistant/pertukaran-shift/{permintaanTukar}/batalkan', [PermintaanTukarController::class, 'cancel'])
        ->name('assistant.swap-requests.cancel');
});
