<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $query = Attendance::with(['student.classes']);

        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }
        if ($request->has('date')) {
            $query->where('date', $request->date);
        }
        if ($request->has('class_id')) {
            $query->whereHas('student', fn($q) => $q->where('class_id', $request->class_id));
        }
        if ($request->has('marked_by')) {
            $query->where('marked_by', $request->marked_by);
        }
        if ($request->has('from') && $request->has('to')) {
            $query->whereBetween('date', [$request->from, $request->to]);
        }
        if ($request->has('student_ids')) {
            $ids = array_filter(explode(',', $request->student_ids));
            $query->whereIn('student_id', $ids);
        }

        return response()->json($query->orderBy('date', 'desc')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|uuid|exists:students,id',
            'date'       => 'required|date',
            'session'    => 'nullable|in:morning,afternoon',
            'status'     => 'required|in:present,absent,late,half_day',
            'reason'     => 'nullable|string',
            'marked_by'  => 'nullable|uuid|exists:teachers,id',
        ]);
        $attendance = Attendance::updateOrCreate(
            ['student_id' => $data['student_id'], 'date' => $data['date'], 'session' => $data['session'] ?? null],
            $data
        );
        return response()->json($attendance, 201);
    }

    public function bulkStore(Request $request)
    {
        $request->validate([
            'records'              => 'required|array',
            'records.*.student_id' => 'required|uuid|exists:students,id',
            'records.*.date'       => 'required|date',
            'records.*.status'     => 'required|in:present,absent,late,half_day',
        ]);

        $created = [];
        foreach ($request->records as $record) {
            $created[] = Attendance::updateOrCreate(
                ['student_id' => $record['student_id'], 'date' => $record['date'], 'session' => $record['session'] ?? null],
                $record
            );
        }
        return response()->json($created, 201);
    }

    public function update(Request $request, string $id)
    {
        $attendance = Attendance::findOrFail($id);
        $attendance->update($request->only(['status', 'reason', 'marked_by']));
        return response()->json($attendance);
    }

    public function destroy(string $id)
    {
        Attendance::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }

    /**
     * POST /attendance/upsert — alias for store (which already uses updateOrCreate)
     */
    public function upsert(Request $request)
    {
        return $this->store($request);
    }
}
