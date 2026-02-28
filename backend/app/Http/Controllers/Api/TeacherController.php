<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\Profile;
use App\Models\Teacher;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        $query = Teacher::with(['profiles', 'classes', 'assignedClasses'])->orderBy('created_at', 'desc');
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        return response()->json($query->get());
    }

    /**
     * GET /teachers/by-user/{userId}
     * Find a teacher record by user_id.
     */
    public function byUser(string $userId)
    {
        $teacher = Teacher::with(['profiles', 'classes', 'assignedClasses'])
            ->where('user_id', $userId)
            ->first();

        if (!$teacher) {
            return response()->json(['message' => 'Teacher not found'], 404);
        }

        return response()->json($teacher);
    }

    /**
     * GET /teacher-classes?teacher_id=X
     * Returns teacher_classes pivot records with class details.
     */
    public function teacherClasses(Request $request)
    {
        if (!$request->has('teacher_id')) {
            return response()->json([]);
        }

        $teacher = Teacher::with('classes')->find($request->teacher_id);
        if (!$teacher) {
            return response()->json([]);
        }

        // Return in the format the frontend expects: [{classes: {id, name, section}}]
        $result = $teacher->classes->map(fn($cls) => [
            'teacher_id' => $teacher->id,
            'class_id'   => $cls->id,
            'classes'    => [
                'id'      => $cls->id,
                'name'    => $cls->name,
                'section' => $cls->section,
            ],
        ]);

        return response()->json($result);
    }

    public function getClasses(string $id)
    {
        $teacher = Teacher::findOrFail($id);
        return response()->json($teacher->classes);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name'       => 'required|string|max:255',
            'email'           => 'nullable|email|unique:users,email',
            'password'        => 'required|string|min:6',
            'phone'           => 'required|string',
            'qualification'   => 'required|string',
            'subjects'        => 'nullable|string',
            'class_teacher_of'=> 'nullable|uuid|exists:classes,id',
            'photo'           => 'nullable|image|max:2048',
        ]);

        DB::beginTransaction();
        try {
            // Generate email if not provided
            $email = $data['email'] ?? null;
            if (!$email) {
                $slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '.', $data['full_name']));
                $email = $slug . '.' . time() . '@school.internal';
            }

            // Generate teacher_id: FIRSTNAME-FIRSTSUBJECT
            $namePart    = strtoupper(preg_replace('/[^a-zA-Z]/', '', explode(' ', $data['full_name'])[0]));
            $subjectList = array_filter(array_map('trim', explode(',', $data['subjects'] ?? '')));
            $subjectPart = strtoupper(preg_replace('/[^a-zA-Z]/', '', $subjectList[0] ?? 'SUB'));
            $baseId      = $namePart . '-' . $subjectPart;

            // Make teacher_id unique
            $teacherId = $baseId;
            $counter   = 1;
            while (Teacher::where('teacher_id', $teacherId)->exists()) {
                $teacherId = $baseId . $counter++;
            }

            // Handle photo upload
            $photoUrl = null;
            if ($request->hasFile('photo')) {
                $path     = $request->file('photo')->store('teachers', 'public');
                $photoUrl = Storage::url($path);
            }

            // Create user
            $user = User::create([
                'name'     => $data['full_name'],
                'email'    => $email,
                'password' => Hash::make($data['password']),
            ]);

            // Create profile
            Profile::create([
                'user_id'   => $user->id,
                'full_name' => $data['full_name'],
                'email'     => $email,
                'phone'     => $data['phone'],
                'photo_url' => $photoUrl,
            ]);

            // Assign teacher role
            UserRole::create([
                'user_id' => $user->id,
                'role'    => 'teacher',
            ]);

            // Create teacher record
            $teacher = Teacher::create([
                'user_id'      => $user->id,
                'teacher_id'   => $teacherId,
                'qualification'=> $data['qualification'],
                'subjects'     => $subjectList ?: null,
                'joining_date' => now(),
                'status'       => 'active',
            ]);

            // Assign as class teacher if requested
            if (!empty($data['class_teacher_of'])) {
                ClassModel::where('id', $data['class_teacher_of'])
                    ->update(['class_teacher_id' => $teacher->id]);
            }

            DB::commit();

            return response()->json($teacher->load(['profiles', 'classes', 'assignedClasses']), 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function show(string $id)
    {
        return response()->json(Teacher::with(['profiles', 'classes', 'assignedClasses'])->findOrFail($id));
    }

    public function update(Request $request, string $id)
    {
        $teacher = Teacher::with(['profiles', 'classes', 'assignedClasses'])->findOrFail($id);

        DB::beginTransaction();
        try {
            // Update teacher record
            // Normalise subjects: frontend may send an array or comma-separated string
            $subjectsRaw = $request->input('subjects');
            if ($request->has('subjects')) {
                if (is_array($subjectsRaw)) {
                    $subjects = array_values(array_filter(array_map('trim', $subjectsRaw)));
                } elseif (is_string($subjectsRaw) && $subjectsRaw !== '') {
                    $subjects = array_values(array_filter(array_map('trim', explode(',', $subjectsRaw))));
                } else {
                    $subjects = [];
                }
            } else {
                $subjects = null;
            }

            $teacherFields = array_filter([
                'qualification' => $request->input('qualification'),
                'subjects'      => $subjects,
                'status'        => $request->input('status'),
            ], fn($v) => $v !== null);

            if ($teacherFields) {
                $teacher->update($teacherFields);
            }

            // Update profile
            $profile = Profile::where('user_id', $teacher->user_id)->first();
            if ($profile) {
                $profileFields = array_filter([
                    'full_name' => $request->input('full_name'),
                    'phone'     => $request->input('phone'),
                ], fn($v) => $v !== null);

                if ($profileFields) {
                    $profile->update($profileFields);
                }
            }

            // Update password if provided
            if ($request->filled('new_password')) {
                User::where('id', $teacher->user_id)
                    ->update(['password' => Hash::make($request->input('new_password'))]);
            }

            // Handle class_teacher_of change
            if ($request->has('class_teacher_of')) {
                $newClassId = $request->input('class_teacher_of');

                // Remove this teacher from any class they are currently class teacher of
                ClassModel::where('class_teacher_id', $teacher->id)
                    ->update(['class_teacher_id' => null]);

                if ($newClassId) {
                    ClassModel::where('id', $newClassId)
                        ->update(['class_teacher_id' => $teacher->id]);
                }
            }

            DB::commit();

            return response()->json($teacher->fresh(['profiles', 'classes', 'assignedClasses']));
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function destroy(string $id)
    {
        $teacher = Teacher::findOrFail($id);

        DB::beginTransaction();
        try {
            // Remove as class teacher
            ClassModel::where('class_teacher_id', $teacher->id)
                ->update(['class_teacher_id' => null]);

            $userId = $teacher->user_id;
            $teacher->delete();

            // Delete user (cascades to profile, user_roles via DB or manual)
            if ($userId) {
                DB::table('user_roles')->where('user_id', $userId)->delete();
                DB::table('profiles')->where('user_id', $userId)->delete();
                DB::table('personal_access_tokens')->where('tokenable_id', $userId)->delete();
                User::where('id', $userId)->delete();
            }

            DB::commit();
            return response()->json(['message' => 'Teacher deleted successfully']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function syncClasses(Request $request, string $id)
    {
        $teacher = Teacher::findOrFail($id);
        $teacher->classes()->sync($request->input('class_ids', []));
        return response()->json(['message' => 'Classes synced']);
    }
}
