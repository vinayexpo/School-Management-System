<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WeeklyExam;
use App\Models\StudentExamResult;
use Illuminate\Http\Request;

class WeeklyExamController extends Controller
{
    public function index(Request $request)
    {
        $query = WeeklyExam::with(['classes', 'subjects', 'syllabus']);

        if ($request->has('class_id'))       $query->where('class_id', $request->class_id);
        if ($request->has('syllabus_type'))  $query->where('syllabus_type', $request->syllabus_type);
        if ($request->has('exam_date_from')) $query->where('exam_date', '>=', $request->exam_date_from);
        if ($request->has('limit'))          $query->limit((int) $request->limit);

        return response()->json($query->orderBy('exam_date', 'desc')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'exam_title'     => 'required|string',
            'class_id'       => 'nullable|uuid|exists:classes,id',
            'subject_id'     => 'nullable|uuid|exists:subjects,id',
            'exam_date'      => 'nullable|date',
            'exam_time'      => 'nullable',
            'total_marks'    => 'integer',
            'syllabus_type'  => 'nullable|string',
            'exam_type_label'=> 'nullable|string',
        ]);
        $exam = WeeklyExam::create($data);
        if ($request->has('syllabus_ids')) {
            $exam->syllabus()->sync($request->syllabus_ids);
        }
        return response()->json($exam->load(['classes', 'subjects', 'syllabus']), 201);
    }

    public function show(string $id)
    {
        return response()->json(WeeklyExam::with(['classes', 'subjects', 'syllabus', 'results.student'])->findOrFail($id));
    }

    public function update(Request $request, string $id)
    {
        $exam = WeeklyExam::findOrFail($id);
        $exam->update($request->only(['exam_title', 'class_id', 'subject_id', 'exam_date', 'exam_time', 'total_marks', 'syllabus_type', 'exam_type_label']));
        if ($request->has('syllabus_ids')) {
            $exam->syllabus()->sync($request->syllabus_ids);
        }
        return response()->json($exam->load(['classes', 'subjects']));
    }

    public function destroy(string $id)
    {
        WeeklyExam::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }

    /**
     * GET /weekly-exams/results
     * Returns student exam results; used by parent portal.
     */
    public function results(Request $request)
    {
        $query = StudentExamResult::with(['weeklyExam.classes', 'weeklyExam.subjects', 'student']);
        if ($request->has('student_id'))     $query->where('student_id', $request->student_id);
        if ($request->has('weekly_exam_id')) $query->where('weekly_exam_id', $request->weekly_exam_id);
        if ($request->has('class_id')) {
            $query->whereHas('weeklyExam', fn($q) => $q->where('class_id', $request->class_id));
        }
        return response()->json($query->get());
    }

    public function storeResult(Request $request, string $id)
    {
        $data = $request->validate([
            'student_id'  => 'required|uuid|exists:students,id',
            'total_marks' => 'nullable|numeric',
            'percentage'  => 'nullable|numeric',
            'grade'       => 'nullable|string',
        ]);
        $data['weekly_exam_id'] = $id;
        $result = StudentExamResult::updateOrCreate(
            ['student_id' => $data['student_id'], 'weekly_exam_id' => $id],
            $data
        );
        return response()->json($result, 201);
    }
}
