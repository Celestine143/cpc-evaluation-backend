<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use Illuminate\Http\Request;

class EvaluationController extends Controller
{
    // Submit an evaluation
    public function submitEvaluation(Request $request) 
    {
        $validated = $request->validate([
            'teacher_id' => 'required|exists:users,id',
            'rating'     => 'required|integer|min:1|max:5',
            'comments'   => 'nullable|string',
        ]);

        Evaluation::create([
            'student_id' => $request->user()->id,
            'teacher_id' => $validated['teacher_id'],
            'rating'     => $validated['rating'],
            'comments'   => $validated['comments'],
        ]);

        return response()->json(['message' => 'Evaluation submitted successfully!'], 201);
    }

    // View anonymous evaluations (Teacher only)
    public function getTeacherEvaluations(Request $request) 
    {
        if ($request->user()->role !== 'teacher') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json(Evaluation::where('teacher_id', $request->user()->id)->get(), 200);
    }
}