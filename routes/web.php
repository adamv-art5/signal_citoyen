<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\CategorieController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SignalementController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\Auth\GoogleController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/a-propos', [PublicController::class, 'about'])->name('about');
Route::get('/carte', [PublicController::class, 'map'])->name('carte');

Route::get('/signaler', function () {
    return redirect()->route(Route::has('signalements.create') ? 'signalements.create' : 'dashboard');
})->name('signaler');

Route::get('/dashboard', function () {
    // Les signalements du citoyen connecté (pour les petits chiffres et la liste du dashboard)
    $signalements = \App\Models\Signalement::where('user_id', auth()->id())
        ->with('categorie')->latest()->get();

    return view('dashboard', compact('signalements'));
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/latest', [NotificationController::class, 'latest'])->name('notifications.latest');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('/signalements/create', [SignalementController::class, 'create'])->name('signalements.create');
    Route::post('/signalements', [SignalementController::class, 'store'])->name('signalements.store');

    Route::get('/signalements', [SignalementController::class, 'index'])->name('signalements.index');
    Route::get('/signalements/{signalement}/edit', [SignalementController::class, 'edit'])->name('signalements.edit');
    Route::put('/signalements/{signalement}', [SignalementController::class, 'update'])->name('signalements.update');
    Route::delete('/signalements/{signalement}', [SignalementController::class, 'destroy'])->name('signalements.destroy');
    
    Route::get('/signalements/{signalement}', [SignalementController::class, 'show'])->name('signalements.show');
    
    Route::get('/publications', [SignalementController::class, 'publications'])->name('signalements.publications');

    Route::post('/signalements/{signalement}/commentaires', [CommentController::class, 'store'])->name('commentaires.store');
    Route::delete('/commentaires/{commentaire}', [CommentController::class, 'destroy'])->name('commentaires.destroy');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/logs', [ActivityLogController::class, 'index'])->name('logs.index');

    Route::get('/signalements', [AdminController::class, 'index'])->name('signalements');
    Route::get('/signalements/{id}', [AdminController::class, 'show'])->name('show');
    Route::post('/signalements/{id}/statut', [AdminController::class, 'updateStatut'])->name('updateStatut');

    Route::resource('categories', CategorieController::class)
        ->except('show')
        ->parameters(['categories' => 'categorie']);

    Route::resource('users', UserController::class);
    Route::patch('/users/{user}/ban', [UserController::class, 'ban'])->name('users.ban');
    Route::patch('/users/{user}/unban', [UserController::class, 'unban'])->name('users.unban');
});

Route::middleware('guest')->group(function () {
    Route::get('auth/google', [GoogleController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');
});
use Illuminate\Support\Facades\File;



Route::get('/image/{path}', function ($path) {
    $fullPath = storage_path('app/public/' . $path);
    if (!File::exists($fullPath)) {
        abort(404);
    }
    return response()->file($fullPath);
})->where('path', '.*')->name('image.show');
require __DIR__.'/auth.php';