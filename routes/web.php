<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Readonly Field Security Demo Routes
Route::get('/user/{id}/edit', [UserController::class, 'edit'])->name('user.edit');
Route::put('/user/{id}', [UserController::class, 'update'])->name('user.update');

// Optional API routes for demonstrating JSON validation
Route::put('/api/user/{id}', [UserController::class, 'apiUpdate'])->name('api.user.update');

// Test route to verify validation
Route::get('/test-validation', function () {
    $user = \App\Models\User::find(1);

    return view('test-validation', compact('user'));
})->name('test.validation');

Route::post('/test-validation', function (\Illuminate\Http\Request $request) {
    return redirect()->back()->with('success', 'Form submitted successfully! The validation middleware allowed this request.');
})->name('test.validation.submit');
