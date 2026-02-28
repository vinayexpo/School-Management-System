<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Timetable;
use Illuminate\Http\Request;

class TimetableController extends Controller
{
    public function index(Request $request)
    {
        $query = Timetable::with(['classes', 'subjects', 'teacher.profiles']);
        if ($request->has('class_id'))    $query->where('class_id', $request->class_id);
        if ($request->has('teacher_id'))  $query->where('teacher_id', $request->teacher_id);
        if ($request->has('day_of_week')) $query->where('day_of_week', $request->day_of_week);
        if ($request->has('is_published')) {
            $query->where('is_published', filter_var($request->is_published, FILTER_VALIDATE_BOOLEAN));
        }
        return response()->json($query->orderBy('day_of_week')->orderBy('period_number')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'class_id'      => 'required|uuid|exists:classes,id',
            'day_of_week'   => 'required|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday',
            'period_number' => 'required|integer',
            'start_time'    => 'required',
            'end_time'      => 'required',
            'subject_id'    => 'nullable|uuid|exists:subjects,id',
            'teacher_id'    => 'nullable|uuid|exists:teachers,id',
            'is_published'  => 'boolean',
        ]);
        return response()->json(Timetable::create($data)->load(['subjects', 'teacher.profiles']), 201);
    }

    public function update(Request $request, string $id)
    {
        $timetable = Timetable::findOrFail($id);
        $timetable->update($request->only([
            'day_of_week', 'period_number', 'start_time', 'end_time',
            'subject_id', 'teacher_id', 'is_published',
        ]));
        return response()->json($timetable);
    }

    public function destroy(string $id)
    {
        Timetable::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }

    public function publishAll(Request $request)
    {
        $request->validate(['class_id' => 'required|uuid|exists:classes,id']);
        Timetable::where('class_id', $request->class_id)->update(['is_published' => true]);
        return response()->json(['message' => 'All timetable entries published']);
    }
}
