<?php

namespace App\Http\Controllers;

use App\Models\User;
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

        Log::info('Login attempt: ', ['id_number' => $request->id_number]);

        $user = User::where('id_number', $request->id_number)->first();

        Log::info('Found user: ', ['user' => $user ? $user->toArray() : null]);

        if (!$user) {
            return response()->json(['message' => 'ID not found'], 401);
        }

        if (!Hash::check($request->password, $user->password)) {
            Log::error('Password check failed for user: ', ['id_number' => $request->id_number]);
            return response()->json(['message' => 'Invalid credentials'], 401);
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

    if (!$user) {
        return response()->json(['message' => 'ID number not found.'], 404);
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

        if (!$user) {
            return response()->json(['message' => 'ID number not found.'], 404);
        }

        $user->update(['password' => Hash::make($request->password)]);

        return response()->json(['message' => 'Password updated successfully.']);
    }
}