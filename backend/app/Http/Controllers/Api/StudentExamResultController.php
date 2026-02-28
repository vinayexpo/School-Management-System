<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StudentExamResult;
use App\Models\Student;
use App\Models\WeeklyExam;
use Illuminate\Http\Request;

class StudentExamResultController extends Controller
{
    public function index(Request $request)
    {
        $query = StudentExamResult::with(['student.classes', 'weeklyExam']);
        if ($request->has('exam_id'))        $query->where('weekly_exam_id', $request->exam_id);
        if ($request->has('weekly_exam_id')) $query->where('weekly_exam_id', $request->weekly_exam_id);
        if ($request->has('student_id'))     $query->where('student_id', $request->student_id);
        return response()->json($query->get());
    }

    public function withDetails(Request $request)
    {
        $query = StudentExamResult::with(['student.classes', 'weeklyExam.classes', 'weeklyExam.subjects']);
        if ($request->has('exam_id'))        $query->where('weekly_exam_id', $request->exam_id);
        if ($request->has('weekly_exam_id')) $query->where('weekly_exam_id', $request->weekly_exam_id);
        if ($request->has('student_id'))     $query->where('student_id', $request->student_id);
        if ($request->has('class_id')) {
            $query->whereHas('student', fn($q) => $q->where('class_id', $request->class_id));
        }
        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $records = $request->input('records') ?? [$request->all()];
        $created = [];
        foreach ($records as $record) {
            if (empty($record['student_id']) || empty($record['weekly_exam_id'])) continue;
            $created[] = StudentExamResult::updateOrCreate(
                ['student_id' => $record['student_id'], 'weekly_exam_id' => $record['weekly_exam_id']],
                $record
            );
        }
        return response()->json($created, 201);
    }

    public function destroyByExam(string $examId)
    {
        StudentExamResult::where('weekly_exam_id', $examId)->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
