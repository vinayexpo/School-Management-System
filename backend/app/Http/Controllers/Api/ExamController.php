<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use Illuminate\Http\Request;

class ExamController extends Controller
{
    public function index(Request $request)
    {
        $query = Exam::with(['classes', 'subjects', 'examCycle']);

        if ($request->has('class_id'))      $query->where('class_id', $request->class_id);
        if ($request->has('exam_cycle_id')) $query->where('exam_cycle_id', $request->exam_cycle_id);
        if ($request->has('exam_date_from')) $query->where('exam_date', '>=', $request->exam_date_from);
        if ($request->has('limit'))          $query->limit((int) $request->limit);

        return response()->json($query->orderBy('exam_date')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'          => 'required|string',
            'class_id'      => 'nullable|uuid|exists:classes,id',
            'subject_id'    => 'nullable|uuid|exists:subjects,id',
            'exam_cycle_id' => 'nullable|uuid|exists:exam_cycles,id',
            'exam_date'     => 'nullable|date',
            'exam_time'     => 'nullable',
            'max_marks'     => 'integer',
        ]);
        return response()->json(Exam::create($data)->load(['classes', 'subjects']), 201);
    }

    public function show(string $id)
    {
        return response()->json(Exam::with(['classes', 'subjects', 'marks.student', 'examCycle'])->findOrFail($id));
    }

    public function update(Request $request, string $id)
    {
        $exam = Exam::findOrFail($id);
        $exam->update($request->only(['name', 'class_id', 'subject_id', 'exam_cycle_id', 'exam_date', 'exam_time', 'max_marks']));
        return response()->json($exam->load(['classes', 'subjects']));
    }

    public function destroy(string $id)
    {
        Exam::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }

    public function bulkStore(Request $request)
    {
        $request->validate(['exams' => 'required|array']);
        $created = [];
        foreach ($request->exams as $exam) {
            $created[] = Exam::create($exam);
        }
        return response()->json($created, 201);
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate(['ids' => 'required|array']);
        Exam::whereIn('id', $request->ids)->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
