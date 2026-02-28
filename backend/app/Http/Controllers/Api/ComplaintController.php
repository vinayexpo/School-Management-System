<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Http\Request;

class ComplaintController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $role = $user->userRole?->role;
        $query = Complaint::with('submitter');
        if ($role !== 'admin') {
            $query->where('submitted_by', $user->id);
        }
        return response()->json($query->orderBy('created_at', 'desc')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'subject' => 'required|string',
            'description' => 'required|string',
        ]);
        $data['submitted_by'] = $request->user()->id;
        return response()->json(Complaint::create($data), 201);
    }

    public function update(Request $request, string $id)
    {
        $complaint = Complaint::findOrFail($id);
        $complaint->update($request->only(['status', 'response']));
        return response()->json($complaint);
    }

    public function destroy(string $id)
    {
        Complaint::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
