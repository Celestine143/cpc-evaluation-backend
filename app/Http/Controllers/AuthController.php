<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller 
{
    // 1. LOGIN
    public function login(Request $request) 
    {
        $request->validate([
            'id_number' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('id_number', $request->id_number)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid ID or Password'], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'user' => $user,
            'token' => $token
        ], 200);
    }

    // 2. STUDENT REGISTRATION
    public function register(Request $request) 
    {
        $validated = $request->validate([
            'name'      => 'required|string',
            'id_number' => 'required|string|unique:users,id_number',
            'password'  => 'required|string|min:6',
            'course'    => 'nullable|string',
            'year_level'=> 'nullable|string',
            'section'   => 'nullable|string',
        ]);

        $user = User::create([
            'name'       => $validated['name'],
            'id_number'  => $validated['id_number'],
            'password'   => Hash::make($validated['password']),
            'course'     => $validated['course'] ?? null,
            'year_level' => $validated['year_level'] ?? null,
            'section'    => $validated['section'] ?? null,
            'role'       => 'student',
        ]);

        return response()->json(['message' => 'Registered successfully', 'user' => $user], 201);
    }

    // 3. ADMIN: CREATE USER (Teacher/Admin)
    public function createUser(Request $request) 
    {
        if (!$request->expectsJson()) {
            return response()->json(['message' => 'Invalid Request Format'], 406);
        }

        if (!$request->user() || $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized: Admin access required'], 403);
        }
        
        $validated = $request->validate([
            'name'      => 'required|string',
            'id_number' => 'required|string|unique:users,id_number',
            'password'  => 'required|string|min:6',
            'role'      => ['required', Rule::in(['teacher', 'admin'])],
        ]);

        $user = User::create([
            'name'      => $validated['name'],
            'id_number' => $validated['id_number'],
            'password'  => Hash::make($validated['password']),
            'role'      => $validated['role'],
        ]);

        return response()->json(['message' => 'User created successfully', 'user' => $user], 201);
    }

    // 4. ADMIN: DELETE USER
    public function deleteUser(Request $request, $id)
    {
        if (!$request->user() || $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $user = User::findOrFail($id);
        $user->delete();

        return response()->json(['message' => 'User deleted successfully'], 200);
    }

    // 5. GET STUDENTS
    public function getStudents(Request $request) 
    {
        if (!$request->user() || !in_array($request->user()->role, ['admin', 'teacher'])) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        return response()->json(User::where('role', 'student')->get(), 200);
    }

    // 6. GET TEACHERS
    public function getTeachers(Request $request) 
    {
        if (!$request->user() || $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        return response()->json(User::where('role', 'teacher')->get(), 200);
    }

    // 7. ADMIN: UPDATE USER
    public function updateUser(Request $request, $id) 
    {
        if (!$request->user() || $request->user()->role !== 'admin') {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $user = User::findOrFail($id);
        $validated = $request->validate([
            'name'      => 'sometimes|string',
            'id_number' => 'sometimes|string|unique:users,id_number,' . $id,
            'role'      => ['sometimes', Rule::in(['teacher', 'admin', 'student'])],
            'password'  => 'sometimes|min:6'
        ]);

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);
        return response()->json(['message' => 'User updated successfully', 'user' => $user], 200);
    }

    // 8. FORGOT PASSWORD
    public function forgotPassword(Request $request)
    {
        $request->validate(['id_number' => 'required|exists:users,id_number']);
        return response()->json(['message' => 'Identity verified.'], 200);
    }

    // 9. RESET PASSWORD
    public function resetPassword(Request $request)
    {
        $request->validate([
            'id_number' => 'required|exists:users,id_number',
            'password'  => 'required|min:6'
        ]);

        $user = User::where('id_number', $request->id_number)->firstOrFail();
        $user->password = Hash::make($request->password);
        $user->save();

        return response()->json(['message' => 'Password reset successfully!'], 200);
    }

    // 10. LOGOUT
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully'], 200);
    }
}