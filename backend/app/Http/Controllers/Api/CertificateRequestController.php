<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CertificateRequest;
use Illuminate\Http\Request;

class CertificateRequestController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = CertificateRequest::with('student.class');
        if ($user->userRole?->role !== 'admin') {
            $query->where('requested_by', $user->id);
        }
        return response()->json($query->orderBy('created_at', 'desc')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|uuid|exists:students,id',
            'certificate_type' => 'required|in:bonafide,transfer,character',
        ]);
        $data['requested_by'] = $request->user()->id;
        return response()->json(CertificateRequest::create($data), 201);
    }

    public function update(Request $request, string $id)
    {
        $cert = CertificateRequest::findOrFail($id);
        $data = $request->only(['status', 'approved_by']);
        $cert->update($data);
        return response()->json($cert);
    }

    public function destroy(string $id)
    {
        CertificateRequest::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
