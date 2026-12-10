
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\StudentController;

// Public home page
Route::get('/', function () {
    return view('welcome');
});

// Guest routes
Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.submit');

    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [AuthController::class, 'register'])
        ->name('register.submit');

});

// Protected routes
Route::middleware('auth')->group(function () {

    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    // Specific data/search routes must precede resource routes.
    Route::get('/courses/search', [CourseController::class, 'search'])
        ->name('courses.search');
    Route::get('/students/data', [StudentController::class, 'data'])
        ->name('students.data');

    // Course routes
    Route::resource('courses', CourseController::class);

    // Student routes
    Route::resource('students', StudentController::class);

});
