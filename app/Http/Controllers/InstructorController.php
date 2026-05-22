<?php

namespace App\Http\Controllers;

use App\Models\Instructor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class InstructorController extends Controller
{
    /**
     * Retrieve instructors filtered by the authenticated student's course.
     */
    public function getInstructorsForStudent(Request $request)
    {
        try {
            $student = $request->user();

            if (!$student || !$student->course) {
                return response()->json(['message' => 'Student profile or course not found'], 404);
            }

            // Clean the student course string (remove invisible spaces)
            $targetCourse = trim($student->course);

            // Use 'LIKE' query to ensure matches even with slight string variations
            // This is the "Full Fix" for the filtering mismatch
            $instructors = Instructor::where('course', 'LIKE', '%' . $targetCourse . '%')
                                     ->orderBy('name', 'asc')
                                     ->get();

            // Log if no instructors are found to help you debug database contents
            if ($instructors->isEmpty()) {
                Log::info("No instructors found for student: " . $student->id . " with course: " . $targetCourse);
            }

            return response()->json($instructors, 200);

        } catch (\Exception $e) {
            Log::error('Error fetching instructors: ' . $e->getMessage());
            return response()->json(['message' => 'Server error occurred'], 500);
        }
    }

    /**
     * Store a new instructor record.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'subject' => 'required|string',
            'course' => 'required|string',
        ]);

        // Clean the input data before saving to ensure consistency
        $validated['course'] = trim($validated['course']);
        
        $instructor = Instructor::create($validated);

        return response()->json($instructor, 201);
    }
}