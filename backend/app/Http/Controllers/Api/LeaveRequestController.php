<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use Illuminate\Http\Request;

class LeaveRequestController extends Controller
{
    public function index(Request $request)
    {
        $query = LeaveRequest::with(['student', 'teacher.user']);
        if ($request->has('status')) $query->where('status', $request->status);
        if ($request->has('request_type')) $query->where('request_type', $request->request_type);

        $user = $request->user();
        $role = $user->userRole?->role;
        if ($role === 'teacher') {
            $teacher = $user->teacher;
            if ($teacher) $query->where('teacher_id', $teacher->id);
        } elseif ($role === 'parent') {
            $parent = $user->parentRecord;
            if ($parent) {
                $studentIds = $parent->students->pluck('id');
                $query->whereIn('student_id', $studentIds);
            }
        }

        return response()->json($query->orderBy('created_at', 'desc')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'nullable|uuid|exists:students,id',
            'teacher_id' => 'nullable|uuid|exists:teachers,id',
            'request_type' => 'required|in:student,teacher',
            'from_date' => 'required|date',
            'to_date' => 'required|date',
            'reason' => 'required|string',
        ]);
        return response()->json(LeaveRequest::create($data), 201);
    }

    public function update(Request $request, string $id)
    {
        $leave = LeaveRequest::findOrFail($id);
        $leave->update($request->only(['status', 'approved_by']));
        return response()->json($leave);
    }

    public function destroy(string $id)
    {
        LeaveRequest::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
