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
        $hashedPassword = Hash::make('password123'); // Reset all to known password for testing
        
        if (!$existingUser) {
            User::create([
                'name' => $instructor->name,
                'id_number' => $instructor->id_number,
                'password' => $hashedPassword,
                'role' => 'teacher',
                'course' => $instructor->course,
            ]);
            $count++;
        } else {
            // Update existing user's password to known password
            $existingUser->password = $hashedPassword;
            $existingUser->save();
        }
    }

    return response()->json(['message' => "Synced $count instructors to users! All have password: password123"]);
});

// Debug: Show all instructors and users
Route::get('/debug/all', function () {
    return response()->json([
        'instructors' => Instructor::all()->toArray(),
        'users' => User::all()->toArray(),
    ]);
});

// Debug: Create a test user manually
Route::get('/debug/create-test-user', function () {
    $user = User::create([
        'name' => 'Test Teacher',
        'id_number' => 'test123',
        'password' => Hash::make('password123'),
        'role' => 'teacher',
        'course' => 'BSIT',
    ]);
    return response()->json(['message' => 'Test user created!', 'user' => $user]);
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

    // Admin: student management
    Route::get('/admin/students', [AuthController::class, 'getAllStudents']);
    Route::post('/admin/add-student', [AuthController::class, 'addStudent']);
    Route::delete('/admin/students/{id}', [AuthController::class, 'deleteStudent']);

    // Evaluations
    Route::post('/evaluations', [EvaluationController::class, 'submitEvaluation']);
    Route::get('/evaluations/{teacherId}', [EvaluationController::class, 'getTeacherEvaluations']);
    Route::get('/my-evaluations', [EvaluationController::class, 'getMyEvaluations']);
    Route::delete('/evaluations/{evaluationId}', [EvaluationController::class, 'deleteEvaluation']);
    Route::get('/my-teacher-evaluations', [EvaluationController::class, 'getMyTeacherEvaluations']);
});