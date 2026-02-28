<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    public function index()
    {
        return response()->json(Subject::orderBy('name')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string',
            'code' => 'nullable|string',
        ]);
        return response()->json(Subject::create($data), 201);
    }

    public function show(string $id)
    {
        return response()->json(Subject::findOrFail($id));
    }

    public function update(Request $request, string $id)
    {
        $subject = Subject::findOrFail($id);
        $subject->update($request->only(['name', 'code']));
        return response()->json($subject);
    }

    public function destroy(string $id)
    {
        Subject::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
