<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Syllabus;
use App\Models\TeacherSyllabusMap;
use Illuminate\Http\Request;

class SyllabusController extends Controller
{
    public function index(Request $request)
    {
        $query = Syllabus::with(['classes', 'subjects', 'schedule', 'teacherMap.teacher.user']);
        if ($request->has('class_id'))   $query->where('class_id', $request->class_id);
        if ($request->has('subject_id')) $query->where('subject_id', $request->subject_id);
        return response()->json($query->orderBy('order')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'class_id'     => 'required|uuid|exists:classes,id',
            'subject_id'   => 'required|uuid|exists:subjects,id',
            'chapter_name' => 'required|string',
            'topics'       => 'nullable|array',
            'order'        => 'nullable|integer',
            'exam_type'    => 'nullable|string',
        ]);
        return response()->json(Syllabus::create($data)->load(['classes', 'subjects']), 201);
    }

    public function show(string $id)
    {
        return response()->json(Syllabus::with(['classes', 'subjects', 'schedule'])->findOrFail($id));
    }

    public function update(Request $request, string $id)
    {
        $syllabus = Syllabus::findOrFail($id);
        $syllabus->update($request->only(['chapter_name', 'topics', 'order', 'exam_type']));
        return response()->json($syllabus->load(['classes', 'subjects']));
    }

    public function destroy(string $id)
    {
        Syllabus::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }

    public function updateTeacherStatus(Request $request, string $id)
    {
        $data = $request->validate([
            'teacher_id' => 'required|uuid|exists:teachers,id',
            'status'     => 'required|in:pending,in_progress,completed',
        ]);
        $map = TeacherSyllabusMap::updateOrCreate(
            ['teacher_id' => $data['teacher_id'], 'syllabus_id' => $id],
            ['status' => $data['status']]
        );
        return response()->json($map);
    }

    /**
     * POST /syllabus/bulk
     * Bulk create syllabus rows, optionally creating teacher-syllabus-map entries.
     */
    public function bulkStore(Request $request)
    {
        $rows     = $request->input('rows', []);
        $teachers = $request->input('teachers', []);
        $created  = [];

        foreach ($rows as $row) {
            if (empty($row['class_id']) || empty($row['chapter_name'])) continue;
            $syllabusItem = Syllabus::create([
                'class_id'     => $row['class_id'],
                'subject_id'   => $row['subject_id'] ?? null,
                'chapter_name' => $row['chapter_name'],
                'topics'       => $row['topics'] ?? null,
                'order'        => $row['order'] ?? 0,
                'exam_type'    => $row['exam_type'] ?? null,
            ]);

            // Create teacher-syllabus-map if teacher assigned
            if (!empty($row['teacher_id'])) {
                TeacherSyllabusMap::updateOrCreate(
                    ['teacher_id' => $row['teacher_id'], 'syllabus_id' => $syllabusItem->id],
                    ['status' => 'pending']
                );
            }

            $created[] = $syllabusItem;
        }

        // Also handle bulk teacher assignments passed separately
        foreach ($teachers as $mapping) {
            if (empty($mapping['teacher_id']) || empty($mapping['syllabus_id'])) continue;
            TeacherSyllabusMap::updateOrCreate(
                ['teacher_id' => $mapping['teacher_id'], 'syllabus_id' => $mapping['syllabus_id']],
                ['status' => $mapping['status'] ?? 'pending']
            );
        }

        return response()->json($created, 201);
    }
}
