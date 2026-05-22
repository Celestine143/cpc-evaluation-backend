<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\InstructorController; // 1. ADD THIS LINE
use Illuminate\Support\Facades\Route;

// --- PUBLIC ROUTES ---
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// --- PASSWORD RESET ROUTES ---
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

// --- PROTECTED ROUTES (Requires Sanctum Token) ---
Route::middleware('auth:sanctum')->group(function () {
    
    // Auth Management
    Route::post('/logout', [AuthController::class, 'logout']);

    // --- ADMIN ONLY ROUTES ---
    Route::post('/admin/create-user', [AuthController::class, 'createUser']);
    Route::delete('/admin/delete-user/{id}', [AuthController::class, 'deleteUser']);
    Route::put('/admin/update-user/{id}', [AuthController::class, 'updateUser']);
    
    // --- DATA RETRIEVAL (Admin/Teacher) ---
    Route::get('/students', [AuthController::class, 'getStudents']);
    Route::get('/teachers', [AuthController::class, 'getTeachers']);

    // --- EVALUATION ROUTES ---
    Route::post('/evaluate', [EvaluationController::class, 'submitEvaluation']);
    Route::get('/teacher/evaluations', [EvaluationController::class, 'getTeacherEvaluations']);

    // --- DYNAMIC INSTRUCTOR RETRIEVAL ---
    // This allows students to fetch only their department's instructors
    Route::get('/instructors', [InstructorController::class, 'getInstructorsForStudent']); 
});