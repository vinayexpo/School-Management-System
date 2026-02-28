<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Fee;
use Illuminate\Http\Request;

class FeeController extends Controller
{
    public function index(Request $request)
    {
        $query = Fee::with('student.class');
        if ($request->has('student_id')) $query->where('student_id', $request->student_id);
        if ($request->has('payment_status')) $query->where('payment_status', $request->payment_status);

        $user = $request->user();
        if ($user->userRole?->role === 'parent') {
            $parent = $user->parentRecord;
            if ($parent) {
                $studentIds = $parent->students->pluck('id');
                $query->whereIn('student_id', $studentIds);
            }
        }

        return response()->json($query->orderBy('due_date')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'student_id' => 'required|uuid|exists:students,id',
            'fee_type' => 'required|string',
            'amount' => 'required|numeric',
            'due_date' => 'required|date',
            'paid_amount' => 'numeric',
            'payment_status' => 'in:paid,unpaid,partial',
            'receipt_number' => 'nullable|string',
        ]);
        return response()->json(Fee::create($data), 201);
    }

    public function update(Request $request, string $id)
    {
        $fee = Fee::findOrFail($id);
        $fee->update($request->only(['paid_amount', 'payment_status', 'receipt_number', 'paid_at']));
        return response()->json($fee);
    }

    public function destroy(string $id)
    {
        Fee::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
