<?php

namespace App\Http\Controllers;

use App\Models\Instructor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;

class InstructorController extends Controller
{
    // 1. GET: Fetch instructors for the Student Dashboard (only visible, matching department)
    public function getInstructorsForStudent(Request $request)
    {
        try {
            $student = $request->user();
            if (!$student || empty($student->course)) {
                return response()->json(['message' => 'Student profile or course not found'], 404);
            }

            // Normalize course string (remove spaces, uppercase) to prevent mismatch errors
            $targetCourse = strtoupper(str_replace(' ', '', $student->course));

            // Fetch ONLY instructors where is_hidden is false (0)
            $instructors = Instructor::where('is_hidden', false)
                ->get()
                ->filter(function ($instructor) use ($targetCourse) {
                    $instCourse = strtoupper(str_replace(' ', '', $instructor->course));
                    return str_contains($instCourse, $targetCourse) || str_contains($targetCourse, $instCourse);
                })->values();

            return response()->json($instructors, 200);
        } catch (\Exception $e) {
            Log::error('Error fetching instructors: ' . $e->getMessage());
            return response()->json(['message' => 'Server error occurred'], 500);
        }
    }

    // 2. POST: Add new instructor (Used by Admin Dashboard)
    public function store(Request $request)
    {
        // Ensure only authenticated admins can create an instructor
        if ($request->user() && $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Validate the incoming fields
        $validated = $request->validate([
            'id_number' => 'required|string|unique:instructors,id_number|unique:users,id_number',
            'name'    => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'course'  => 'required|string|max:255',
            'password' => 'required|string|min:6',
        ]);

        try {
            // Clean the course data and set default visibility before saving
            $validated['course'] = strtoupper(trim($validated['course']));
            $validated['is_hidden'] = false; 
            $hashedPassword = Hash::make($validated['password']);
            $validated['password'] = $hashedPassword;
            
            // Save to the 'instructors' table
            $instructor = Instructor::create($validated);

            Log::info('Created instructor: ', ['instructor' => $instructor]);

            // Create corresponding User record for login
            $user = User::create([
                'name' => $validated['name'],
                'id_number' => $validated['id_number'],
                'password' => $hashedPassword,
                'role' => 'teacher',
                'course' => $validated['course'],
            ]);

            Log::info('Created user: ', ['user' => $user]);

            return response()->json([
                'message' => 'Instructor added successfully', 
                'instructor' => $instructor,
                'user' => $user
            ], 201);
        } catch (\Exception $e) {
            Log::error('Error creating instructor/user: ' . $e->getMessage());
            return response()->json(['message' => 'Error creating instructor: ' . $e->getMessage()], 500);
        }
    }

    // 3. POST: Hide an instructor (Used by Admin Dashboard "Remove" feature)
    public function hideInstructor(Request $request, $id)
    {
        if ($request->user() && $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $instructor = Instructor::findOrFail($id);
        $instructor->is_hidden = true;
        $instructor->save();

        return response()->json(['message' => 'Instructor hidden successfully']);
    }

    // 4. GET: Fetch ALL instructors (Used by Admin Dashboard to list everything)
    public function getAllTeachers(Request $request)
    {
        try {
            // Return everything so the admin can see and manage them all
            $instructors = Instructor::all();
            return response()->json($instructors, 200);
        } catch (\Exception $e) {
            Log::error('Error fetching all teachers: ' . $e->getMessage());
            return response()->json(['message' => 'Server error occurred'], 500);
        }
    }

    // 5. Alias for store (matches route name)
    public function addInstructor(Request $request)
    {
        return $this->store($request);
    }

    // 6. Alias for hideInstructor (matches route name)
    public function deleteTeacher(Request $request, $id)
    {
        return $this->hideInstructor($request, $id);
    }
}