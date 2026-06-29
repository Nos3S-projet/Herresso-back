<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BienController;
use App\Http\Controllers\Api\VisiteController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ChambreController;

// Status

Route::get('/status', fn() => response()->json(['status' => 'ok']));

// Routes publiques
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);
Route::get('/biens',      [BienController::class, 'index']);
Route::get('/biens/{id}', [BienController::class, 'show']);

// Routes protégées
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout',    [AuthController::class, 'logout']);
    Route::get('/me',         [AuthController::class, 'me']);
    Route::put('/profil',     [AuthController::class, 'updateProfil']);

    // Documents privés
    Route::get('/documents/{path}', function ($path) {
        $path = str_replace('__', '/', $path);
        if (!Storage::disk('local')->exists($path)) abort(404);
        return response()->file(Storage::disk('local')->path($path));
    })->where('path', '.*');


   


    Route::get('/biens/{id}/chambres',     [ChambreController::class, 'index']);
    Route::post('/biens/{id}/chambres',    [ChambreController::class, 'store']);
    Route::put('/chambres/{id}',           [ChambreController::class, 'update']);
    Route::delete('/chambres/{id}',        [ChambreController::class, 'destroy']);


    Route::post('/biens',               [BienController::class, 'store']);
    Route::delete('/biens/{id}',        [BienController::class, 'destroy']);
    Route::get('/mes-biens',            [BienController::class, 'mesBiens']);
    Route::post('/biens/{id}/signaler', [BienController::class, 'signaler']);

        
    Route::get('/visites', [VisiteController::class, 'index']);
    Route::post('/visites', [VisiteController::class, 'store']);
    Route::get('/visites-recues', [VisiteController::class, 'visitesRecues']);
    Route::get('/visites/{id}', [VisiteController::class, 'show']);
    Route::put('/visites/{id}', [VisiteController::class, 'update']);
    Route::delete('/visites/{id}', [VisiteController::class, 'destroy']);
    Route::patch('/visites/{id}/repondre', [VisiteController::class, 'repondre']);  
 


    
    Route::post('/reservations',                [ReservationController::class, 'store']);
    Route::get('/mes-reservations',             [ReservationController::class, 'mesReservations']);
    Route::patch('/reservations/{id}/annuler',  [ReservationController::class, 'annuler']);
    Route::get('/reservations-recues',          [ReservationController::class, 'reservationsRecues']);

    
    Route::get('/notifications',                  [NotificationController::class, 'index']);
    Route::patch('/notifications/{id}/lire',      [NotificationController::class, 'marquerLue']);
    Route::patch('/notifications/lire-tout',      [NotificationController::class, 'marquerToutesLues']);
    Route::post('/notifications/token',           [NotificationController::class, 'saveToken']);
});