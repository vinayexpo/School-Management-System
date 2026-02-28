<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ParentModel;
use App\Models\Profile;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    /**
     * GET /profile  —  current user's profile
     */
    public function show(Request $request)
    {
        $user    = $request->user()->load('profile', 'userRole');
        $profile = $user->profile;
        return response()->json([
            'id'        => $user->id,
            'name'      => $user->name,
            'email'     => $user->email,
            'role'      => $user->userRole?->role,
            'full_name' => $profile?->full_name ?? $user->name,
            'phone'     => $profile?->phone,
            'photo_url' => $profile?->photo_url,
        ]);
    }

    /**
     * PUT /profile  —  update name/phone
     */
    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'full_name' => 'nullable|string|max:255',
            'phone'     => 'nullable|string|max:20',
            'name'      => 'nullable|string|max:255',
        ]);

        // Update user name if provided
        if (!empty($data['name'])) {
            $user->update(['name' => $data['name']]);
        } elseif (!empty($data['full_name'])) {
            $user->update(['name' => $data['full_name']]);
        }

        // Update or create profile
        $profile = Profile::firstOrCreate(['user_id' => $user->id], ['email' => $user->email]);
        if (!empty($data['full_name'])) $profile->full_name = $data['full_name'];
        if (!empty($data['phone']))     $profile->phone     = $data['phone'];
        $profile->save();

        return response()->json([
            'id'        => $user->id,
            'name'      => $user->name,
            'email'     => $user->email,
            'full_name' => $profile->full_name ?? $user->name,
            'phone'     => $profile->phone,
            'photo_url' => $profile->photo_url,
        ]);
    }

    /**
     * PUT /profile/change-password
     */
    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'new_password'     => 'required|string|min:6|confirmed',
        ]);

        $user = $request->user();
        if (!Hash::check($data['current_password'], $user->password)) {
            return response()->json(['message' => 'Current password is incorrect'], 422);
        }

        $user->update(['password' => Hash::make($data['new_password'])]);
        return response()->json(['message' => 'Password updated successfully']);
    }

    /**
     * POST /profile/upload-photo
     */
    public function uploadPhoto(Request $request)
    {
        $request->validate(['photo' => 'required|image|max:4096']);

        $user = $request->user();
        $path = $request->file('photo')->store('profiles', 'public');
        $url  = Storage::url($path);

        $profile = Profile::firstOrCreate(['user_id' => $user->id], ['email' => $user->email]);
        $profile->update(['photo_url' => $url]);

        return response()->json(['photo_url' => $url]);
    }

    /**
     * GET /profile/teacher-details  —  teacher record for current user
     */
    public function teacherDetails(Request $request)
    {
        $user    = $request->user();
        $teacher = Teacher::with(['profiles', 'classes', 'assignedClasses'])
            ->where('user_id', $user->id)
            ->first();

        if (!$teacher) {
            return response()->json(['message' => 'Teacher record not found'], 404);
        }

        return response()->json($teacher);
    }

    /**
     * GET /profile/parent-details  —  parent record for current user
     */
    public function parentDetails(Request $request)
    {
        $user   = $request->user();
        $parent = ParentModel::with(['students.classes'])
            ->where('user_id', $user->id)
            ->first();

        if (!$parent) {
            return response()->json(['message' => 'Parent record not found'], 404);
        }

        return response()->json($parent);
    }

    /**
     * GET /profiles  —  all profiles (admin use)
     */
    public function index(Request $request)
    {
        $query = Profile::query();
        if ($request->has('user_ids')) {
            $ids = array_filter(explode(',', $request->user_ids));
            $query->whereIn('user_id', $ids);
        }
        return response()->json($query->get());
    }
}
