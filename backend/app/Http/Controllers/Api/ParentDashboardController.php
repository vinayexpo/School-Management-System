<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Exam;
use App\Models\Fee;
use App\Models\Homework;
use App\Models\ParentModel;
use App\Models\WeeklyExam;
use Illuminate\Http\Request;

class ParentDashboardController extends Controller
{
    public function stats(Request $request)
    {
        $user   = $request->user();
        $today  = now()->toDateString();

        // Find parent record with students
        $parent = ParentModel::where('user_id', $user->id)
            ->with(['students.classes'])
            ->first();

        if (!$parent) {
            return response()->json([
                'children'            => [],
                'announcements'       => [],
                'upcoming_comp_exams' => [],
                'upcoming_exams'      => [],
                'pending_homework'    => 0,
                'pending_fees'        => 0,
            ]);
        }

        $students   = $parent->students;
        $classIds   = $students->pluck('class_id')->filter()->unique()->values()->all();
        $studentIds = $students->pluck('id')->all();

        // Format children for frontend
        $children = $students->map(fn($s) => [
            'id'               => $s->id,
            'full_name'        => $s->full_name,
            'admission_number' => $s->admission_number,
            'photo_url'        => $s->photo_url,
            'status'           => $s->status,
            'class_id'         => $s->class_id,
            'classes'          => $s->classes ? [
                'name'    => $s->classes->name,
                'section' => $s->classes->section,
            ] : null,
        ]);

        // Upcoming exams
        $upcomingExams = collect();
        try {
            if (!empty($classIds)) {
                $upcomingExams = Exam::with(['classes', 'subjects'])
                    ->whereIn('class_id', $classIds)
                    ->where('exam_date', '>=', $today)
                    ->orderBy('exam_date')
                    ->limit(5)
                    ->get();
            }
        } catch (\Exception $e) {}

        // Upcoming competitive exams
        $upcomingCompExams = collect();
        try {
            $upcomingCompExams = WeeklyExam::with(['classes', 'subjects'])
                ->where('syllabus_type', 'competitive')
                ->where('exam_date', '>=', $today)
                ->orderBy('exam_date')
                ->limit(5)
                ->get();
        } catch (\Exception $e) {}

        // Pending homework count
        $pendingHomework = 0;
        try {
            if (!empty($classIds)) {
                $pendingHomework = Homework::whereIn('class_id', $classIds)
                    ->where('due_date', '>=', $today)
                    ->count();
            }
        } catch (\Exception $e) {}

        // Unpaid fees count
        $pendingFees = 0;
        try {
            if (!empty($studentIds)) {
                $pendingFees = Fee::whereIn('student_id', $studentIds)
                    ->where('payment_status', 'unpaid')
                    ->count();
            }
        } catch (\Exception $e) {}

        // Recent announcements
        $announcements = collect();
        try {
            $announcements = Announcement::orderBy('created_at', 'desc')
                ->limit(5)
                ->get(['id', 'title', 'created_at']);
        } catch (\Exception $e) {}

        return response()->json([
            'children'            => $children,
            'announcements'       => $announcements,
            'upcoming_comp_exams' => $upcomingCompExams,
            'upcoming_exams'      => $upcomingExams,
            'pending_homework'    => $pendingHomework,
            'pending_fees'        => $pendingFees,
        ]);
    }

    /**
     * GET /parent/children
     * Returns the list of children linked to the current parent user.
     */
    public function children(Request $request)
    {
        $user   = $request->user();
        $parent = ParentModel::where('user_id', $user->id)
            ->with(['students.classes'])
            ->first();

        if (!$parent) {
            return response()->json([]);
        }

        $children = $parent->students->map(fn($s) => [
            'id'               => $s->id,
            'full_name'        => $s->full_name,
            'admission_number' => $s->admission_number,
            'photo_url'        => $s->photo_url,
            'status'           => $s->status,
            'class_id'         => $s->class_id,
            'classes'          => $s->classes ? [
                'id'      => $s->classes->id,
                'name'    => $s->classes->name,
                'section' => $s->classes->section,
            ] : null,
        ]);

        return response()->json($children);
    }
}
