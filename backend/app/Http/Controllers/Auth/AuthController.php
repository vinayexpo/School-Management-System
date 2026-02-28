<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $role = $user->userRole?->role;

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'role' => $role,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out successfully']);
    }

    public function me(Request $request)
    {
        $user = $request->user()->load('userRole', 'profile');
        return response()->json([
            'id'       => $user->id,
            'name'     => $user->name,
            'email'    => $user->email,
            'role'     => $user->userRole?->role,
            'profile'  => $user->profile,
            'full_name'=> $user->profile?->full_name ?? $user->name,
        ]);
    }

    public function profile(Request $request)
    {
        $user = $request->user()->load('profile');
        $profile = $user->profile;
        return response()->json([
            'id'        => $user->id,
            'name'      => $user->name,
            'email'     => $user->email,
            'full_name' => $profile?->full_name ?? $user->name,
            'phone'     => $profile?->phone,
            'photo_url' => $profile?->photo_url,
        ]);
    }

    /**
     * GET /auth/teacher-email?teacher_id=X
     * Looks up a teacher's email by their teacher_id so the login form can resolve it.
     */
    public function teacherEmail(Request $request)
    {
        $teacherId = $request->query('teacher_id');
        if (!$teacherId) {
            return response()->json(['message' => 'teacher_id required'], 422);
        }

        $teacher = \App\Models\Teacher::where('teacher_id', $teacherId)->first();
        if (!$teacher) {
            return response()->json(['message' => 'Teacher not found'], 404);
        }

        $user = User::find($teacher->user_id);
        return response()->json(['email' => $user?->email]);
    }

    /**
     * GET /auth/parent-email?student_id=X
     * Looks up a parent's email by their student's admission number (login_id).
     */
    public function parentEmail(Request $request)
    {
        $studentId = $request->query('student_id');
        if (!$studentId) {
            return response()->json(['message' => 'student_id required'], 422);
        }

        // Try admission_number or login_id
        $student = \App\Models\Student::where('admission_number', $studentId)
            ->orWhere('login_id', $studentId)
            ->first();

        if (!$student) {
            return response()->json(['message' => 'Student not found'], 404);
        }

        // Find linked parent
        $parentLink = \Illuminate\Support\Facades\DB::table('student_parents')
            ->where('student_id', $student->id)
            ->first();

        if (!$parentLink) {
            return response()->json(['message' => 'No parent linked to this student'], 404);
        }

        $parent = \App\Models\ParentModel::find($parentLink->parent_id);
        if (!$parent) {
            return response()->json(['message' => 'Parent not found'], 404);
        }

        $user = User::find($parent->user_id);
        return response()->json([
            'email'      => $user?->email,
            'student_id' => $student->id,
        ]);
    }

    /**
     * GET /admin-user
     * Returns the first admin user's profile info (for messaging).
     */
    public function adminUser()
    {
        $adminRole = \App\Models\UserRole::where('role', 'admin')->first();
        if (!$adminRole) {
            return response()->json(['message' => 'No admin found'], 404);
        }

        $user    = User::find($adminRole->user_id);
        $profile = Profile::where('user_id', $adminRole->user_id)->first();

        return response()->json([
            'id'        => $user?->id,
            'user_id'   => $user?->id,
            'name'      => $user?->name,
            'full_name' => $profile?->full_name ?? $user?->name,
            'email'     => $user?->email,
            'photo_url' => $profile?->photo_url,
            'role'      => 'admin',
        ]);
    }
}
