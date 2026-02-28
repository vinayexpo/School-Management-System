<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FullResetController extends Controller
{
    public function __invoke(Request $request)
    {
        $currentUserId = $request->user()->id;

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            // Delete in FK-safe order (matching original edge function order)
            DB::table('exam_marks')->delete();
            DB::table('student_exam_answers')->delete();
            DB::table('student_exam_results')->delete();
            DB::table('question_papers')->delete();
            DB::table('exams')->delete();
            DB::table('exam_cycles')->delete();
            DB::table('attendance')->delete();
            DB::table('homework')->delete();
            DB::table('fees')->delete();
            DB::table('leave_requests')->delete();
            DB::table('certificate_requests')->delete();
            DB::table('complaints')->delete();
            DB::table('student_reports')->delete();
            DB::table('messages')->delete();
            DB::table('notifications')->delete();
            DB::table('timetable')->delete();
            DB::table('announcements')->delete();
            DB::table('weekly_exam_syllabus')->delete();
            DB::table('weekly_exams')->delete();
            DB::table('teacher_syllabus_map')->delete();
            DB::table('syllabus_schedule')->delete();
            DB::table('syllabus')->delete();
            DB::table('lead_call_logs')->delete();
            DB::table('lead_status_history')->delete();
            DB::table('leads')->delete();
            DB::table('gallery_images')->delete();
            DB::table('gallery_folders')->delete();
            DB::table('student_parents')->delete();
            DB::table('students')->delete();
            DB::table('teacher_classes')->delete();
            DB::table('teachers')->delete();
            DB::table('parents')->delete();
            DB::table('classes')->delete();
            DB::table('subjects')->delete();

            // Delete all users except current admin
            $otherUserIds = DB::table('user_roles')
                ->where('user_id', '!=', $currentUserId)
                ->pluck('user_id');

            if ($otherUserIds->isNotEmpty()) {
                DB::table('profiles')->whereIn('user_id', $otherUserIds)->delete();
                DB::table('user_roles')->whereIn('user_id', $otherUserIds)->delete();
                DB::table('users')->whereIn('id', $otherUserIds)->delete();
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        return response()->json([
            'success' => true,
            'message' => 'Full reset complete. All data and accounts deleted except yours.',
        ]);
    }
}
