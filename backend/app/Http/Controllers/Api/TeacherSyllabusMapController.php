<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TeacherSyllabusMap;
use Illuminate\Http\Request;

class TeacherSyllabusMapController extends Controller
{
    public function index(Request $request)
    {
        $query = TeacherSyllabusMap::with(['teacher.profiles', 'syllabus']);
        if ($request->has('teacher_id')) $query->where('teacher_id', $request->teacher_id);
        if ($request->has('syllabus_id')) $query->where('syllabus_id', $request->syllabus_id);
        return response()->json($query->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'teacher_id'  => 'required|uuid|exists:teachers,id',
            'syllabus_id' => 'required|uuid|exists:syllabus,id',
            'status'      => 'nullable|string',
        ]);
        $map = TeacherSyllabusMap::updateOrCreate(
            ['teacher_id' => $data['teacher_id'], 'syllabus_id' => $data['syllabus_id']],
            $data
        );
        return response()->json($map, 201);
    }

    public function destroy(string $id)
    {
        TeacherSyllabusMap::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
