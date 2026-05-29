<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Instructor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'id_number' => 'required|string',
            'password'  => 'required|string',
        ]);

        Log::info('Login attempt: ', [
            'id_number' => $request->id_number
        ]);

        // Check users table first
        $user = User::where('id_number', $request->id_number)->first();

        // If no user found, check instructors table!
        if (!$user) {
            Log::info('No user found, checking instructors table');
            $instructor = Instructor::where('id_number', $request->id_number)->first();
            
            if ($instructor) {
                Log::info('Found instructor, creating user record');
                // Create user record from instructor
                $user = User::create([
                    'name'       => $instructor->name,
                    'id_number'  => $instructor->id_number,
                    'password'   => Hash::make('password123'), // Default password for synced instructors
                    'role'       => 'teacher',
                    'course'     => $instructor->course,
                ]);
            }
        }

        // Still no user found?
        if (!$user) {
            Log::error('ID not found in either table');
            return response()->json([
                'message' => 'ID not found',
                'available_user_ids' => User::all('id_number')->pluck('id_number')->toArray(),
                'available_instructor_ids' => Instructor::all('id_number')->pluck('id_number')->toArray()
            ], 401);
        }

        // Check password
        if (!Hash::check($request->password, $user->password)) {
            Log::error('Password check failed for user: ', ['id_number' => $request->id_number]);
            return response()->json(['message' => 'Invalid credentials (try password: password123)'], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        Log::info('Login successful: ', ['id_number' => $request->id_number]);

        return response()->json([
            'token' => $token,
            'user'  => [
                'id'         => $user->id,
                'name'       => $user->name,
                'id_number'  => $user->id_number,
                'role'       => $user->role,
                'course'     => $user->course,
                'year_level' => $user->year_level,
                'section'    => $user->section,
            ],
        ]);
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'id_number'  => 'required|string|unique:users,id_number',
            'password'   => 'required|string|min:6',
            'role'       => 'nullable|string|in:admin,teacher,student',
            'course'     => 'nullable|string',
            'year_level' => 'nullable|string',
            'section'    => 'nullable|string',
        ]);

        $user = User::create([
            'name'       => $validated['name'],
            'id_number'  => $validated['id_number'],
            'password'   => Hash::make($validated['password']),
            'role'       => $validated['role'] ?? 'student',
            'course'     => $validated['course'] ?? null,
            'year_level' => $validated['year_level'] ?? null,
            'section'    => $validated['section'] ?? null,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json(['token' => $token, 'user' => $user], 201);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out']);
    }
    public function forgotPassword(Request $request)
    {
        $request->validate(['id_number' => 'required|string']);

        $user = User::where('id_number', $request->id_number)->first();
        
        // If no user, check instructors table and create user if needed
        if (!$user) {
            $instructor = Instructor::where('id_number', $request->id_number)->first();
            if ($instructor) {
                // Create user record
                $user = User::create([
                    'name'       => $instructor->name,
                    'id_number'  => $instructor->id_number,
                    'password'   => Hash::make('password123'),
                    'role'       => 'teacher',
                    'course'     => $instructor->course,
                ]);
            }
        }

        if (!$user) {
            return response()->json([
                'message' => 'ID number not found.',
                'available_user_ids' => User::all('id_number')->pluck('id_number')->toArray(),
                'available_instructor_ids' => Instructor::all('id_number')->pluck('id_number')->toArray()
            ], 404);
        }

        return response()->json(['message' => 'Identity confirmed.'], 200);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'id_number' => 'required|string',
            'password'  => 'required|string|min:6',
        ]);

        $user = User::where('id_number', $request->id_number)->first();
        
        // If no user, check instructors table and create user if needed
        if (!$user) {
            $instructor = Instructor::where('id_number', $request->id_number)->first();
            if ($instructor) {
                // Create user record
                $user = User::create([
                    'name'       => $instructor->name,
                    'id_number'  => $instructor->id_number,
                    'password'   => Hash::make('password123'),
                    'role'       => 'teacher',
                    'course'     => $instructor->course,
                ]);
            }
        }

        if (!$user) {
            return response()->json([
                'message' => 'ID number not found.',
                'available_user_ids' => User::all('id_number')->pluck('id_number')->toArray(),
                'available_instructor_ids' => Instructor::all('id_number')->pluck('id_number')->toArray()
            ], 404);
        }

        $user->update(['password' => Hash::make($request->password)]);

        return response()->json(['message' => 'Password updated successfully.']);
    }

    // Admin: Get all students
    public function getAllStudents(Request $request)
    {
        if ($request->user() && $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $students = User::where('role', 'student')->get();
        return response()->json($students, 200);
    }

    // Admin: Add new student
    public function addStudent(Request $request)
    {
        if ($request->user() && $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'name'       => 'required|string|max:255',
            'id_number'  => 'required|string|unique:users,id_number',
            'password'   => 'required|string|min:6',
            'course'     => 'required|string',
            'year_level' => 'required|string',
            'section'    => 'required|string',
        ]);

        $user = User::create([
            'name'       => $validated['name'],
            'id_number'  => $validated['id_number'],
            'password'   => Hash::make($validated['password']),
            'role'       => 'student',
            'course'     => strtoupper(trim($validated['course'])),
            'year_level' => $validated['year_level'],
            'section'    => $validated['section'],
        ]);

        return response()->json(['message' => 'Student added successfully', 'user' => $user], 201);
    }

    // Admin: Delete student
    public function deleteStudent(Request $request, $id)
    {
        if ($request->user() && $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $user = User::findOrFail($id);
        if ($user->role !== 'student') {
            return response()->json(['message' => 'Only students can be deleted here'], 400);
        }
        $user->delete();
        return response()->json(['message' => 'Student deleted successfully']);
    }
}