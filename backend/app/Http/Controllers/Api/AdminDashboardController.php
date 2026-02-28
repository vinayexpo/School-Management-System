<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\CertificateRequest;
use App\Models\ClassModel;
use App\Models\Complaint;
use App\Models\Exam;
use App\Models\LeaveRequest;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\WeeklyExam;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function stats(Request $request)
    {
        $today = now()->toDateString();
        $nextWeek = now()->addDays(7)->toDateString();

        // Core counts — always return these even if others fail
        $totalStudents = Student::count();
        $totalTeachers = Teacher::count();
        $totalClasses  = ClassModel::count();

        // Today's attendance rate
        $todayAttendanceRate = 0;
        try {
            $presentToday = DB::table('attendance')
                ->where('date', $today)
                ->whereIn('status', ['present', 'late', 'half_day'])
                ->distinct()
                ->count('student_id');
            $todayAttendanceRate = $totalStudents > 0
                ? round(($presentToday / $totalStudents) * 100, 1)
                : 0;
        } catch (\Exception $e) {
            // Attendance table may be empty or not exist
        }

        // Pending approvals
        $pendingLeaves = 0;
        $pendingCertificates = 0;
        $openComplaints = 0;
        try {
            $pendingLeaves       = LeaveRequest::where('status', 'pending')->count();
            $pendingCertificates = CertificateRequest::where('status', 'pending')->count();
            $openComplaints      = Complaint::whereIn('status', ['open', 'in_progress'])->count();
        } catch (\Exception $e) {
            // Tables may not exist yet
        }

        // Upcoming exams (next 7 days)
        $todayExams = collect();
        try {
            $todayExams = Exam::with(['classes', 'subjects'])
                ->where('exam_date', '>=', $today)
                ->where('exam_date', '<=', $nextWeek)
                ->orderBy('exam_date')
                ->limit(5)
                ->get();
        } catch (\Exception $e) {}

        // Upcoming competitive weekly exams
        $upcomingCompExams = collect();
        try {
            $upcomingCompExams = WeeklyExam::with(['classes', 'subjects'])
                ->where('syllabus_type', 'competitive')
                ->where('exam_date', '>=', $today)
                ->orderBy('exam_date')
                ->limit(5)
                ->get();
        } catch (\Exception $e) {}

        // Recent announcements
        $recentAnnouncements = collect();
        try {
            $recentAnnouncements = Announcement::orderBy('created_at', 'desc')
                ->limit(5)
                ->get(['id', 'title', 'created_at']);
        } catch (\Exception $e) {}

        return response()->json([
            'totalStudents'       => $totalStudents,
            'totalTeachers'       => $totalTeachers,
            'totalClasses'        => $totalClasses,
            'todayAttendanceRate' => $todayAttendanceRate,
            'pendingLeaves'       => $pendingLeaves,
            'pendingCertificates' => $pendingCertificates,
            'openComplaints'      => $openComplaints,
            'todayExams'          => $todayExams,
            'upcomingCompExams'   => $upcomingCompExams,
            'recentAnnouncements' => $recentAnnouncements,
        ]);
    }
}
