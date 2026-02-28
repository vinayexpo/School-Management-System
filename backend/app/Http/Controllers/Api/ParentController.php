<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ParentModel;
use Illuminate\Http\Request;

class ParentController extends Controller
{
    public function index(Request $request)
    {
        $query = ParentModel::with('user', 'students');
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        return response()->json($query->get());
    }

    public function show(string $id)
    {
        return response()->json(ParentModel::with('user', 'students.classes')->findOrFail($id));
    }

    /**
     * GET /parents/{id}/students
     * Returns student_parents pivot rows for a given parent.
     */
    public function students(string $id)
    {
        $parent = ParentModel::with('students.classes')->findOrFail($id);
        // Return in a format the frontend can use: [{student_id, id, ...student}]
        return response()->json($parent->students->map(fn($s) => array_merge(
            $s->toArray(),
            ['student_id' => $s->id]
        )));
    }

    public function update(Request $request, string $id)
    {
        $parent = ParentModel::findOrFail($id);
        $parent->update($request->only(['phone']));
        return response()->json($parent->load('user'));
    }
}
