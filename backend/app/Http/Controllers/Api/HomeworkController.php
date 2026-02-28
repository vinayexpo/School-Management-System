<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Homework;
use Illuminate\Http\Request;

class HomeworkController extends Controller
{
    public function index(Request $request)
    {
        $query = Homework::with(['classes', 'subjects', 'teacher.profiles']);

        if ($request->has('class_id')) {
            $query->where('class_id', $request->class_id);
        }
        if ($request->has('class_ids')) {
            $ids = array_filter(explode(',', $request->class_ids));
            $query->whereIn('class_id', $ids);
        }
        if ($request->has('due_date_from')) {
            $query->where('due_date', '>=', $request->due_date_from);
        }

        return response()->json($query->orderBy('due_date')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'class_id'       => 'required|uuid|exists:classes,id',
            'subject_id'     => 'nullable|uuid|exists:subjects,id',
            'title'          => 'required|string',
            'description'    => 'nullable|string',
            'due_date'       => 'required|date',
            'attachment_url' => 'nullable|string',
            'created_by'     => 'nullable|uuid|exists:teachers,id',
        ]);
        return response()->json(Homework::create($data)->load(['classes', 'subjects']), 201);
    }

    public function show(string $id)
    {
        return response()->json(Homework::with(['classes', 'subjects', 'teacher.profiles'])->findOrFail($id));
    }

    public function update(Request $request, string $id)
    {
        $homework = Homework::findOrFail($id);
        $homework->update($request->only(['title', 'description', 'due_date', 'attachment_url']));
        return response()->json($homework);
    }

    public function destroy(string $id)
    {
        Homework::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
