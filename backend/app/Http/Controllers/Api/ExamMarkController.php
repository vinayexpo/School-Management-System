<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamMark;
use Illuminate\Http\Request;

class ExamMarkController extends Controller
{
    public function index(Request $request)
    {
        $query = ExamMark::with(['exam.subject', 'student.class']);
        if ($request->has('exam_id')) $query->where('exam_id', $request->exam_id);
        if ($request->has('student_id')) $query->where('student_id', $request->student_id);
        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'exam_id' => 'required|uuid|exists:exams,id',
            'student_id' => 'required|uuid|exists:students,id',
            'marks_obtained' => 'nullable|numeric',
            'grade' => 'nullable|string',
            'remarks' => 'nullable|string',
        ]);
        $mark = ExamMark::updateOrCreate(
            ['exam_id' => $data['exam_id'], 'student_id' => $data['student_id']],
            $data
        );
        return response()->json($mark, 201);
    }

    public function bulkStore(Request $request)
    {
        $request->validate([
            'marks' => 'required|array',
            'marks.*.exam_id' => 'required|uuid|exists:exams,id',
            'marks.*.student_id' => 'required|uuid|exists:students,id',
            'marks.*.marks_obtained' => 'nullable|numeric',
        ]);

        $created = [];
        foreach ($request->marks as $mark) {
            $created[] = ExamMark::updateOrCreate(
                ['exam_id' => $mark['exam_id'], 'student_id' => $mark['student_id']],
                $mark
            );
        }
        return response()->json($created, 201);
    }

    public function update(Request $request, string $id)
    {
        $mark = ExamMark::findOrFail($id);
        $mark->update($request->only(['marks_obtained', 'grade', 'remarks']));
        return response()->json($mark);
    }

    public function destroy(string $id)
    {
        ExamMark::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }

    public function withDetails(Request $request)
    {
        $query = ExamMark::with(['exam.subject', 'exam.classes', 'exam.examCycle', 'student.classes']);
        if ($request->has('exam_id'))    $query->where('exam_id', $request->exam_id);
        if ($request->has('student_id')) $query->where('student_id', $request->student_id);
        if ($request->has('class_id')) {
            $query->whereHas('student', fn($q) => $q->where('class_id', $request->class_id));
        }
        return response()->json($query->get());
    }
}
