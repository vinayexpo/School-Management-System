<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WeeklyExam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WeeklyExamSyllabusController extends Controller
{
    /**
     * GET /weekly-exam-syllabus
     * Returns all weekly_exam_syllabus pivot records.
     */
    public function index(Request $request)
    {
        $query = DB::table('weekly_exam_syllabus')
            ->join('weekly_exams', 'weekly_exams.id', '=', 'weekly_exam_syllabus.weekly_exam_id')
            ->join('syllabus', 'syllabus.id', '=', 'weekly_exam_syllabus.syllabus_id')
            ->select(
                'weekly_exam_syllabus.*',
                'weekly_exams.exam_title',
                'syllabus.chapter_name',
                'syllabus.class_id',
                'syllabus.subject_id'
            );

        if ($request->has('weekly_exam_id')) {
            $query->where('weekly_exam_syllabus.weekly_exam_id', $request->weekly_exam_id);
        }

        return response()->json($query->get());
    }

    /**
     * POST /weekly-exam-syllabus
     * Accepts an array of {weekly_exam_id, syllabus_id} or a single object.
     */
    public function store(Request $request)
    {
        $records = $request->input('records') ?? [$request->all()];
        $inserted = [];
        foreach ($records as $record) {
            if (empty($record['weekly_exam_id']) || empty($record['syllabus_id'])) continue;
            $exists = DB::table('weekly_exam_syllabus')
                ->where('weekly_exam_id', $record['weekly_exam_id'])
                ->where('syllabus_id', $record['syllabus_id'])
                ->exists();
            if (!$exists) {
                DB::table('weekly_exam_syllabus')->insert([
                    'weekly_exam_id' => $record['weekly_exam_id'],
                    'syllabus_id'    => $record['syllabus_id'],
                ]);
                $inserted[] = $record;
            }
        }
        return response()->json($inserted, 201);
    }

    /**
     * DELETE /weekly-exam-syllabus/by-exam/{examId}
     */
    public function destroyByExam(string $examId)
    {
        DB::table('weekly_exam_syllabus')
            ->where('weekly_exam_id', $examId)
            ->delete();
        return response()->json(['message' => 'Deleted']);
    }

    /**
     * DELETE /weekly-exam-syllabus/{id}
     * Delete by weekly_exam_id (used as the record identifier).
     */
    public function destroy(string $id)
    {
        DB::table('weekly_exam_syllabus')->where('weekly_exam_id', $id)->delete();
        return response()->json(['message' => 'Deleted']);
    }
}
