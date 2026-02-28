<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $query = Student::with(['classes', 'parents.user']);

        if ($request->has('class_id')) {
            $query->where('class_id', $request->class_id);
        }
        if ($request->has('class_ids')) {
            $ids = array_filter(explode(',', $request->class_ids));
            $query->whereIn('class_id', $ids);
        }
        if ($request->has('ids')) {
            $ids = array_filter(explode(',', $request->ids));
            $query->whereIn('id', $ids);
        }
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // If the requesting user is a parent, only return their students
        $user = $request->user();
        $role = $user->userRole?->role;
        if ($role === 'parent') {
            $parent = $user->parentRecord;
            if ($parent) {
                $query->whereHas('parents', fn($q) => $q->where('parents.id', $parent->id));
            } else {
                return response()->json([]);
            }
        }

        return response()->json($query->orderBy('full_name')->get());
    }

    public function show(string $id)
    {
        return response()->json(Student::with(['classes', 'parents.user'])->findOrFail($id));
    }

    public function update(Request $request, string $id)
    {
        $student = Student::findOrFail($id);
        $student->update($request->only([
            'full_name', 'photo_url', 'date_of_birth', 'class_id', 'address',
            'blood_group', 'parent_name', 'parent_phone', 'emergency_contact',
            'emergency_contact_name', 'status',
        ]));
        return response()->json($student->load('classes'));
    }

    public function destroy(string $id)
    {
        Student::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
