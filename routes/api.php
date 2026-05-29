<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\InstructorController;
use App\Models\User;
use App\Models\Instructor;
use Illuminate\Support\Facades\Hash;

// Debug: List all users
Route::get('/debug/users', function () {
    return response()->json(User::all()->toArray());
});

// Debug: Sync all instructors to users (creates User records for existing Instructors)
Route::get('/debug/sync-instructors', function () {
    $count = 0;
    $instructors = Instructor::all();
    foreach ($instructors as $instructor) {
        $existingUser = User::where('id_number', $instructor->id_number)->first();
        if (!$existingUser) {
            $hashedPassword = $instructor->password;
            // If instructor's password is not hashed, hash a default
            if (strlen($instructor->password) < 20) {
                $hashedPassword = Hash::make('password123'); // Default password
            }
            
            User::create([
                'name' => $instructor->name,
                'id_number' => $instructor->id_number,
                'password' => $hashedPassword,
                'role' => 'teacher',
                'course' => $instructor->course,
            ]);
            $count++;
        }
    }

    return response()->json(['message' => "Synced $count instructors to users!"]);
});

// Debug: Show all instructors and users
Route::get('/debug/all', function () {
    return response()->json([
        'instructors' => Instructor::all()->toArray(),
        'users' => User::all()->toArray(),
    ]);
});

// Public
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

// Protected
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    // Teachers list (for student dashboard)
    Route::get('/teachers', [EvaluationController::class, 'getAllTeachers']);

    // Admin: instructor management
    Route::post('/admin/add-instructor', [InstructorController::class, 'addInstructor']);
    Route::delete('/admin/teachers/{id}', [InstructorController::class, 'deleteTeacher']);

    // Evaluations
    Route::post('/evaluations', [EvaluationController::class, 'submitEvaluation']);
    Route::get('/evaluations/{teacherId}', [EvaluationController::class, 'getTeacherEvaluations']);
    Route::get('/my-evaluations', [EvaluationController::class, 'getMyEvaluations']);
    Route::delete('/evaluations/{evaluationId}', [EvaluationController::class, 'deleteEvaluation']);
    Route::get('/my-teacher-evaluations', [EvaluationController::class, 'getMyTeacherEvaluations']);
});