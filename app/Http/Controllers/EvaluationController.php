<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Models\Instructor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EvaluationController extends Controller
{
    // Helper function to normalize course names consistently
    private function normalizeCourse($courseStr)
    {
        $clean = strtolower(str_replace([' ', '-', '_'], '', $courseStr ?? ''));
        if ($clean === 'bsit' || $clean === 'bachelorofscienceininformationtechnology') return 'bsit';
        if ($clean === 'hm' || $clean === 'hospitalitymanagement') return 'hm';
        if ($clean === 'bsed' || $clean === 'bachelorofsecondaryeducation') return 'bsed';
        if ($clean === 'beed' || $clean === 'bachelorofelementaryeducation') return 'beed';
        return $clean;
    }

    // 1. Existing method to save evaluations
    public function submitEvaluation(Request $request) 
    {
        // Accept both numeric ID and id_number for teacher_id for backward compatibility
        $validated = $request->validate([
            'teacher_id'     => 'required', // Can be either numeric (instructor.id) or string (instructor.id_number)
            'type'           => 'nullable|in:teacher,student',
            'rating'         => 'nullable|integer|min:1|max:5',
            'comments'       => 'nullable|string',
            'evaluator_name' => 'nullable|string',
            'respect'        => 'nullable|integer|min:1|max:5',
            'communication'  => 'nullable|integer|min:1|max:5',
            'leadership'     => 'nullable|integer|min:1|max:5',
            'clarity'        => 'nullable|integer|min:1|max:5',
            'participation'  => 'nullable|integer|min:1|max:5',
            'feedback'       => 'nullable|integer|min:1|max:5',
            'motivation'     => 'nullable|integer|min:1|max:5',
            'strengths'      => 'nullable|string',
            'improvement'    => 'nullable|string',
            'recommend'      => 'nullable|string',
            'manages_time'   => 'nullable|string',
            'approachable'   => 'nullable|string',
            'like_most'      => 'nullable|string',
        ]);

        // Find instructor by either id or id_number
        $instructor = is_numeric($validated['teacher_id']) 
            ? Instructor::find($validated['teacher_id']) 
            : Instructor::where('id_number', $validated['teacher_id'])->first();

        if (!$instructor) {
            return response()->json(['message' => 'Instructor not found'], 404);
        }

        // Determine type from user role if not provided
        $type = $validated['type'] ?? ($request->user()->role === 'teacher' ? 'teacher' : 'student');

        // Calculate average rating if not provided
        $ratingValues = [];
        foreach (['rating', 'respect', 'communication', 'leadership', 'clarity', 'participation', 'feedback', 'motivation'] as $field) {
            if (isset($validated[$field]) && $validated[$field] > 0) {
                $ratingValues[] = $validated[$field];
            }
        }
        $averageScore = !empty($ratingValues) 
            ? array_sum($ratingValues) / count($ratingValues) 
            : ($validated['rating'] ?? 3);

        // Build comments string from feedback fields if comments not provided
        $commentsParts = [];
        if (!empty($validated['strengths'])) $commentsParts[] = "Strengths: " . $validated['strengths'];
        if (!empty($validated['improvement'])) $commentsParts[] = "Areas for Improvement: " . $validated['improvement'];
        if (!empty($validated['recommend'])) $commentsParts[] = "Recommend: " . $validated['recommend'];
        if (!empty($validated['manages_time'])) $commentsParts[] = "Manages Time: " . $validated['manages_time'];
        if (!empty($validated['approachable'])) $commentsParts[] = "Approachable: " . $validated['approachable'];
        if (!empty($validated['like_most'])) $commentsParts[] = "Liked Most: " . $validated['like_most'];
        
        $comments = $validated['comments'] ?? implode('; ', $commentsParts);

        try {
            Evaluation::create([
                'evaluator_id'   => $request->user()->id,
                'teacher_id'     => $instructor->id,
                'type'           => $type,
                'rating'         => $averageScore,
                'average_score'  => $averageScore,
                'comments'       => $comments,
                'evaluator_name' => 'Anonymously',
                'respect'        => $validated['respect'] ?? null,
                'communication'  => $validated['communication'] ?? null,
                'leadership'     => $validated['leadership'] ?? null,
                'clarity'        => $validated['clarity'] ?? null,
                'participation'  => $validated['participation'] ?? null,
                'feedback'       => $validated['feedback'] ?? null,
                'motivation'     => $validated['motivation'] ?? null,
            ]);

            return response()->json(['message' => 'Evaluation submitted successfully!'], 201);
            
        } catch (\Exception $e) {
            Log::error('Evaluation Save Error: ' . $e->getMessage());
            return response()->json(['message' => 'Database error: ' . $e->getMessage()], 500);
        }
    }

    // 2. New method to fetch evaluations for a specific teacher
    public function getTeacherEvaluations($teacherId)
    {
        // Find the instructor by their ID number
        $instructor = Instructor::where('id_number', $teacherId)->first();

        if (!$instructor) {
            return response()->json(['message' => 'Teacher not found'], 404);
        }

        // Get all evaluations for this teacher
        $evaluations = Evaluation::where('teacher_id', $instructor->id)->get();

        return response()->json($evaluations);
    }

    // 3. Get all teachers for student/admin dashboard
    public function getAllTeachers(Request $request)
    {
        try {
            $user = $request->user();
            
            if ($user->role === 'admin') {
                // Return all instructors for admin
                $instructors = Instructor::all();
                return response()->json($instructors, 200);
            }

            // For students, return only visible, course-matching instructors
            if (empty($user->course)) {
                return response()->json(['message' => 'Student profile or course not found'], 404);
            }

            $targetCourse = $this->normalizeCourse($user->course);

            $instructors = Instructor::where('is_hidden', false)
                ->get()
                ->filter(function ($instructor) use ($targetCourse) {
                    $instCourse = $this->normalizeCourse($instructor->course);
                    return $targetCourse === $instCourse;
                })->values();

            return response()->json($instructors, 200);
        } catch (\Exception $e) {
            Log::error('Error fetching teachers: ' . $e->getMessage());
            return response()->json(['message' => 'Server error occurred'], 500);
        }
    }

    // 4. Get evaluations submitted by current user
    public function getMyEvaluations(Request $request)
    {
        $evaluations = Evaluation::where('evaluator_id', $request->user()->id)->get();
        return response()->json($evaluations);
    }

    // 5. Delete an evaluation
    public function deleteEvaluation($evaluationId)
    {
        $evaluation = Evaluation::findOrFail($evaluationId);
        $evaluation->delete();
        return response()->json(['message' => 'Evaluation deleted successfully']);
    }

    // 6. Get evaluations for current teacher
    public function getMyTeacherEvaluations(Request $request)
    {
        $user = $request->user();
        $instructor = Instructor::where('id_number', $user->id_number)->first();
        
        if (!$instructor) {
            return response()->json(['message' => 'Teacher not found'], 404);
        }

        $evaluations = Evaluation::where('teacher_id', $instructor->id)->get();
        return response()->json($evaluations);
    }
}