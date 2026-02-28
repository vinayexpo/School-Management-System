<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StudentReport;
use Illuminate\Http\Request;

class StudentReportController extends Controller
{
    public function index(Request $request)
    {
        $query = StudentReport::with(['student', 'teacher.user']);
        if ($request->has('student_id')) $query->where('student_id', $request->student_id);
        if ($request->has('student_ids')) {
            $ids = array_filter(explode(',', $request->student_ids));
            $query->whereIn('student_id', $ids);
        }

        $user = $request->user();
        if ($user->userRole?->role === 'parent') {
            $parent = $user->parentRecord;
            if ($parent) {
                $studentIds = $parent->students->pluck('id');
                $query->whereIn('student_id', $studentIds)->where('parent_visible', true);
            }
        }

        return response()->json($query->orderBy('created_at', 'desc')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|uuid|exists:students,id',
            'category' => 'required|in:discipline,academic,health',
            'description' => 'required|string',
            'severity' => 'nullable|in:low,medium,high',
            'parent_visible' => 'boolean',
            'created_by' => 'nullable|uuid|exists:teachers,id',
        ]);
        return response()->json(StudentReport::create($data), 201);
    }

    public function update(Request $request, string $id)
    {
        $report = StudentReport::findOrFail($id);
        $report->update($request->only(['description', 'severity', 'parent_visible']));
        return response()->json($report);
    }

    public function destroy(string $id)
    {
        StudentReport::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
