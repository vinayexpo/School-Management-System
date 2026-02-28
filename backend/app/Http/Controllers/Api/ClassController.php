<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use Illuminate\Http\Request;

class ClassController extends Controller
{
    public function index(Request $request)
    {
        $query = ClassModel::with(['classTeacher.profiles'])->withCount('students');

        if ($request->has('class_teacher_id')) {
            $query->where('class_teacher_id', $request->class_teacher_id);
        }
        if ($request->has('ids')) {
            $ids = array_filter(explode(',', $request->ids));
            $query->whereIn('id', $ids);
        }

        return response()->json($query->orderBy('name')->orderBy('section')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'             => 'required|string',
            'section'          => 'required|string',
            'academic_year'    => 'sometimes|string',
            'class_teacher_id' => 'nullable|uuid|exists:teachers,id',
        ]);
        $class = ClassModel::create($data);
        return response()->json($class->load('classTeacher.profiles'), 201);
    }

    public function show(string $id)
    {
        return response()->json(
            ClassModel::with(['classTeacher.profiles'])->withCount('students')->findOrFail($id)
        );
    }

    public function update(Request $request, string $id)
    {
        $class = ClassModel::findOrFail($id);
        $class->update($request->only(['name', 'section', 'academic_year', 'class_teacher_id']));
        return response()->json($class->load('classTeacher.profiles'));
    }

    public function destroy(string $id)
    {
        ClassModel::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
