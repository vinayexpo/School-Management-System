<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamCycle;
use Illuminate\Http\Request;

class ExamCycleController extends Controller
{
    public function index()
    {
        return response()->json(ExamCycle::orderBy('created_at', 'desc')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'          => 'nullable|string',
            'exam_type'     => 'nullable|string',
            'cycle_number'  => 'nullable|integer',
            'academic_year' => 'nullable|string',
            'start_date'    => 'nullable|date',
            'end_date'      => 'nullable|date',
            'is_active'     => 'boolean',
        ]);

        if (empty($data['name']) && !empty($data['exam_type'])) {
            $num = $data['cycle_number'] ?? 1;
            $data['name'] = $data['exam_type'] . ' Cycle #' . $num;
        }

        return response()->json(ExamCycle::create($data), 201);
    }

    public function show(string $id)
    {
        return response()->json(ExamCycle::with('exams.subject')->findOrFail($id));
    }

    public function update(Request $request, string $id)
    {
        $cycle = ExamCycle::findOrFail($id);
        $cycle->update($request->only([
            'name', 'exam_type', 'cycle_number', 'academic_year',
            'start_date', 'end_date', 'is_active',
        ]));
        return response()->json($cycle);
    }

    public function destroy(string $id)
    {
        ExamCycle::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }

    public function deactivateByType(Request $request)
    {
        $request->validate(['exam_type' => 'required|string']);
        ExamCycle::where('exam_type', $request->exam_type)
            ->where('is_active', true)
            ->update(['is_active' => false]);
        return response()->json(['message' => 'Deactivated']);
    }
}
