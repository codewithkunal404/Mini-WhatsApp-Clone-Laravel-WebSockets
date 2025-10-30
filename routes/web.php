<?php

use App\Http\Controllers\ChatController;
use Illuminate\Support\Facades\Route;

// 🔐 Auth routes
Route::get('/login', [ChatController::class, 'showLogin'])->name('login');
Route::post('/login', [ChatController::class, 'login'])->name('login.page');
Route::get('/register', [ChatController::class, 'showRegister'])->name('register.page');
Route::post('/register', [ChatController::class, 'register'])->name('register');
Route::get('/logout', [ChatController::class, 'logout'])->name('logout');

// 💬 Chat system
Route::middleware('checkUser')->group(function () {
    Route::get('/', [ChatController::class, 'index']);
    Route::post('/add-contact', [ChatController::class, 'addContact']);
    Route::post('/send', [ChatController::class, 'sendMessage']);
    Route::get('/messages/{sender}/{receiver}', [ChatController::class, 'getMessages']);
    Route::post('/messages/read/{sender}/{receiver}', [ChatController::class, 'markAsRead']);
});
