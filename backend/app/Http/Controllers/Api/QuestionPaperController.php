<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\QuestionPaper;
use Illuminate\Http\Request;

class QuestionPaperController extends Controller
{
    public function index(Request $request)
    {
        $query = QuestionPaper::with(['exam']);
        if ($request->has('exam_id')) $query->where('exam_id', $request->exam_id);
        return response()->json($query->orderBy('created_at', 'desc')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'exam_id'    => 'nullable|uuid|exists:exams,id',
            'weekly_exam_id' => 'nullable|uuid|exists:weekly_exams,id',
            'status'     => 'nullable|string',
        ]);
        $data['created_by'] = $request->user()->id;
        return response()->json(QuestionPaper::create($data), 201);
    }

    public function show(string $id)
    {
        return response()->json(QuestionPaper::with(['questions', 'exam'])->findOrFail($id));
    }

    public function update(Request $request, string $id)
    {
        $paper = QuestionPaper::findOrFail($id);
        $paper->update($request->only(['status']));
        return response()->json($paper);
    }

    public function destroy(string $id)
    {
        QuestionPaper::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }

    public function recalculateTotals(string $id)
    {
        // No-op placeholder — totals are computed on the fly in the frontend
        return response()->json(['message' => 'OK']);
    }

    // ── Questions ─────────────────────────────────────────────────────────────

    public function questionsIndex(Request $request)
    {
        $query = Question::query();
        if ($request->has('question_paper_id')) $query->where('question_paper_id', $request->question_paper_id);
        return response()->json($query->orderBy('created_at')->get());
    }

    public function questionsStore(Request $request)
    {
        $data = $request->validate([
            'question_paper_id' => 'required|uuid|exists:question_papers,id',
            'text'              => 'required|string',
            'options'           => 'nullable|array',
            'correct_answer'    => 'nullable|string',
            'marks'             => 'nullable|numeric',
        ]);
        return response()->json(Question::create($data), 201);
    }

    public function questionsUpdate(Request $request, string $id)
    {
        $question = Question::findOrFail($id);
        $question->update($request->only(['text', 'options', 'correct_answer', 'marks']));
        return response()->json($question);
    }

    public function questionsDestroy(string $id)
    {
        Question::findOrFail($id)->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
