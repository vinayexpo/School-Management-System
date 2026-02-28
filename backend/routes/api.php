<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Api\ClassController;
use App\Http\Controllers\Api\SubjectController;
use App\Http\Controllers\Api\TeacherController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\ParentController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\HomeworkController;
use App\Http\Controllers\Api\TimetableController;
use App\Http\Controllers\Api\ExamCycleController;
use App\Http\Controllers\Api\ExamController;
use App\Http\Controllers\Api\ExamMarkController;
use App\Http\Controllers\Api\SyllabusController;
use App\Http\Controllers\Api\WeeklyExamController;
use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\LeaveRequestController;
use App\Http\Controllers\Api\FeeController;
use App\Http\Controllers\Api\ComplaintController;
use App\Http\Controllers\Api\CertificateRequestController;
use App\Http\Controllers\Api\StudentReportController;
use App\Http\Controllers\Api\GalleryController;
use App\Http\Controllers\Api\LeadController;
use App\Http\Controllers\Api\AppSettingsController;
use App\Http\Controllers\Api\CreateStudentController;
use App\Http\Controllers\Api\AdminCreateUserController;
use App\Http\Controllers\Api\FullResetController;
use App\Http\Controllers\Api\SetupController;
use App\Http\Controllers\Api\AdminDashboardController;
use App\Http\Controllers\Api\ParentDashboardController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\QuestionPaperController;
use App\Http\Controllers\Api\StudentExamResultController;
use App\Http\Controllers\Api\TeacherSyllabusMapController;
use App\Http\Controllers\Api\WeeklyExamSyllabusController;
use Illuminate\Support\Facades\Route;

// ── First-time Setup (public, only works when no users exist) ─────────────────
Route::get('setup/check', [SetupController::class, 'check']);
Route::post('setup', [SetupController::class, 'create']);

// ── Auth ─────────────────────────────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
    // Lookup endpoints — used by login form (public so unauthenticated users can resolve email)
    Route::get('teacher-email', [AuthController::class, 'teacherEmail']);
    Route::get('parent-email',  [AuthController::class, 'parentEmail']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me',      [AuthController::class, 'me']);
        Route::get('profile', [AuthController::class, 'profile']);
    });
});

// ── Authenticated routes ──────────────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    // Current user profile (used by dashboards)
    Route::get('profile',                 [ProfileController::class, 'show']);
    Route::put('profile',                 [ProfileController::class, 'update']);
    Route::put('profile/change-password', [ProfileController::class, 'changePassword']);
    Route::post('profile/upload-photo',   [ProfileController::class, 'uploadPhoto']);
    Route::get('profile/teacher-details', [ProfileController::class, 'teacherDetails']);
    Route::get('profile/parent-details',  [ProfileController::class, 'parentDetails']);
    Route::get('profiles',                [ProfileController::class, 'index']);

    // Auth helpers
    Route::get('auth/me',      [AuthController::class, 'me']);
    Route::get('admin-user',   [AuthController::class, 'adminUser']);

    // Classes
    Route::apiResource('classes', ClassController::class);

    // Subjects
    Route::apiResource('subjects', SubjectController::class);

    // Teachers
    Route::get('teachers',                      [TeacherController::class, 'index']);
    Route::post('teachers',                     [TeacherController::class, 'store']);
    Route::get('teachers/by-user/{userId}',     [TeacherController::class, 'byUser']);
    Route::get('teachers/{id}',                 [TeacherController::class, 'show']);
    Route::put('teachers/{id}',                 [TeacherController::class, 'update']);
    Route::delete('teachers/{id}',              [TeacherController::class, 'destroy']);
    Route::get('teachers/{id}/classes',         [TeacherController::class, 'getClasses']);
    Route::post('teachers/{id}/sync-classes',   [TeacherController::class, 'syncClasses']);

    // Teacher-classes pivot (for messaging class filtering)
    Route::get('teacher-classes', [TeacherController::class, 'teacherClasses']);

    // Students
    Route::get('students',      [StudentController::class, 'index']);
    Route::get('students/{id}', [StudentController::class, 'show']);
    Route::put('students/{id}', [StudentController::class, 'update']);
    Route::delete('students/{id}', [StudentController::class, 'destroy']);

    // Parents
    Route::get('parents',                [ParentController::class, 'index']);
    Route::get('parents/{id}',           [ParentController::class, 'show']);
    Route::put('parents/{id}',           [ParentController::class, 'update']);
    Route::get('parents/{id}/students',  [ParentController::class, 'students']);

    // Attendance
    Route::get('attendance',         [AttendanceController::class, 'index']);
    Route::post('attendance',        [AttendanceController::class, 'store']);
    Route::post('attendance/bulk',   [AttendanceController::class, 'bulkStore']);
    Route::post('attendance/upsert', [AttendanceController::class, 'upsert']);
    Route::put('attendance/{id}',    [AttendanceController::class, 'update']);
    Route::delete('attendance/{id}', [AttendanceController::class, 'destroy']);

    // Homework
    Route::apiResource('homework', HomeworkController::class);

    // Timetable
    Route::put('timetable/publish-all', [TimetableController::class, 'publishAll']);
    Route::get('timetable',             [TimetableController::class, 'index']);
    Route::post('timetable',            [TimetableController::class, 'store']);
    Route::put('timetable/{id}',        [TimetableController::class, 'update']);
    Route::delete('timetable/{id}',     [TimetableController::class, 'destroy']);

    // Exam Cycles
    Route::put('exam-cycles/deactivate-by-type', [ExamCycleController::class, 'deactivateByType']);
    Route::apiResource('exam-cycles', ExamCycleController::class);

    // Exams
    Route::post('exams/bulk',   [ExamController::class, 'bulkStore']);
    Route::delete('exams/bulk', [ExamController::class, 'bulkDestroy']);
    Route::apiResource('exams', ExamController::class);

    // Exam Marks
    Route::get('exam-marks/with-details', [ExamMarkController::class, 'withDetails']);
    Route::get('exam-marks',              [ExamMarkController::class, 'index']);
    Route::post('exam-marks',             [ExamMarkController::class, 'store']);
    Route::post('exam-marks/bulk',        [ExamMarkController::class, 'bulkStore']);
    Route::put('exam-marks/{id}',         [ExamMarkController::class, 'update']);
    Route::delete('exam-marks/{id}',      [ExamMarkController::class, 'destroy']);

    // Syllabus
    Route::post('syllabus/bulk',                        [SyllabusController::class, 'bulkStore']);
    Route::apiResource('syllabus', SyllabusController::class);
    Route::post('syllabus/{id}/teacher-status',         [SyllabusController::class, 'updateTeacherStatus']);

    // Teacher-Syllabus Map
    Route::get('teacher-syllabus-map',      [TeacherSyllabusMapController::class, 'index']);
    Route::post('teacher-syllabus-map',     [TeacherSyllabusMapController::class, 'store']);
    Route::delete('teacher-syllabus-map/{id}', [TeacherSyllabusMapController::class, 'destroy']);

    // Weekly Exams — static routes MUST come before wildcard {id} routes
    Route::get('weekly-exams',               [WeeklyExamController::class, 'index']);
    Route::post('weekly-exams',              [WeeklyExamController::class, 'store']);
    Route::get('weekly-exams/results',       [WeeklyExamController::class, 'results']);
    Route::get('weekly-exams/{id}',          [WeeklyExamController::class, 'show']);
    Route::put('weekly-exams/{id}',          [WeeklyExamController::class, 'update']);
    Route::delete('weekly-exams/{id}',       [WeeklyExamController::class, 'destroy']);
    Route::post('weekly-exams/{id}/results', [WeeklyExamController::class, 'storeResult']);

    // Weekly Exam Syllabus (pivot)
    Route::get('weekly-exam-syllabus',                          [WeeklyExamSyllabusController::class, 'index']);
    Route::post('weekly-exam-syllabus',                         [WeeklyExamSyllabusController::class, 'store']);
    Route::delete('weekly-exam-syllabus/by-exam/{examId}',      [WeeklyExamSyllabusController::class, 'destroyByExam']);
    Route::delete('weekly-exam-syllabus/{id}',                  [WeeklyExamSyllabusController::class, 'destroy']);

    // Student Exam Results
    Route::get('student-exam-results/with-details',             [StudentExamResultController::class, 'withDetails']);
    Route::get('student-exam-results',                          [StudentExamResultController::class, 'index']);
    Route::post('student-exam-results',                         [StudentExamResultController::class, 'store']);
    Route::delete('student-exam-results/by-exam/{examId}',      [StudentExamResultController::class, 'destroyByExam']);

    // Question Papers
    Route::get('question-papers',                           [QuestionPaperController::class, 'index']);
    Route::post('question-papers',                          [QuestionPaperController::class, 'store']);
    Route::get('question-papers/{id}',                      [QuestionPaperController::class, 'show']);
    Route::put('question-papers/{id}',                      [QuestionPaperController::class, 'update']);
    Route::delete('question-papers/{id}',                   [QuestionPaperController::class, 'destroy']);
    Route::put('question-papers/{id}/recalculate-totals',   [QuestionPaperController::class, 'recalculateTotals']);

    // Questions
    Route::get('questions',      [QuestionPaperController::class, 'questionsIndex']);
    Route::post('questions',     [QuestionPaperController::class, 'questionsStore']);
    Route::put('questions/{id}', [QuestionPaperController::class, 'questionsUpdate']);
    Route::delete('questions/{id}', [QuestionPaperController::class, 'questionsDestroy']);

    // Announcements
    Route::get('announcements',         [AnnouncementController::class, 'index']);
    Route::post('announcements',        [AnnouncementController::class, 'store']);
    Route::put('announcements/{id}',    [AnnouncementController::class, 'update']);
    Route::delete('announcements/{id}', [AnnouncementController::class, 'destroy']);

    // Messages
    Route::get('messages/contacts',  [MessageController::class, 'contacts']);
    Route::get('messages',           [MessageController::class, 'index']);
    Route::post('messages',          [MessageController::class, 'store']);
    Route::post('messages/mark-read',[MessageController::class, 'markRead']);

    // Notifications
    Route::get('notifications',                  [NotificationController::class, 'index']);
    Route::put('notifications/{id}/read',        [NotificationController::class, 'markRead']);
    Route::post('notifications/mark-all-read',   [NotificationController::class, 'markAllRead']);
    Route::put('notifications/mark-all-read',    [NotificationController::class, 'markAllRead']);
    Route::delete('notifications/delete-read',   [NotificationController::class, 'deleteRead']);
    Route::delete('notifications/{id}',          [NotificationController::class, 'destroy']);

    // Leave Requests
    Route::apiResource('leave-requests', LeaveRequestController::class);

    // Fees
    Route::get('fees',          [FeeController::class, 'index']);
    Route::post('fees',         [FeeController::class, 'store']);
    Route::put('fees/{id}',     [FeeController::class, 'update']);
    Route::delete('fees/{id}',  [FeeController::class, 'destroy']);

    // Complaints
    Route::apiResource('complaints', ComplaintController::class);

    // Certificate Requests
    Route::apiResource('certificate-requests', CertificateRequestController::class);

    // Student Reports
    Route::apiResource('student-reports', StudentReportController::class);

    // Gallery
    Route::get('gallery/folders',         [GalleryController::class, 'folders']);
    Route::post('gallery/folders',        [GalleryController::class, 'storeFolder']);
    Route::put('gallery/folders/{id}',    [GalleryController::class, 'updateFolder']);
    Route::delete('gallery/folders/{id}', [GalleryController::class, 'destroyFolder']);
    Route::get('gallery/images',          [GalleryController::class, 'images']);
    Route::post('gallery/images',         [GalleryController::class, 'storeImage']);
    Route::put('gallery/images/{id}',     [GalleryController::class, 'updateImage']);
    Route::delete('gallery/images/{id}',  [GalleryController::class, 'destroyImage']);

    // Leads
    Route::get('leads',                               [LeadController::class, 'index']);
    Route::post('leads',                              [LeadController::class, 'store']);
    Route::post('leads/bulk',                         [LeadController::class, 'bulk']);
    Route::get('leads/settings',                      [LeadController::class, 'getSettings']);
    Route::put('leads/settings',                      [LeadController::class, 'updateSettings']);
    Route::get('leads/settings/audit-log',            [LeadController::class, 'settingsAuditLog']);
    Route::get('leads/teacher-permissions',           [LeadController::class, 'teacherPermissions']);
    Route::put('leads/teacher-permissions/{teacherId}', [LeadController::class, 'updateTeacherPermission']);
    Route::get('leads/{id}',                          [LeadController::class, 'show']);
    Route::put('leads/{id}',                          [LeadController::class, 'update']);
    Route::put('leads/{id}/status',                   [LeadController::class, 'updateStatus']);
    Route::delete('leads/{id}',                       [LeadController::class, 'destroy']);
    Route::post('leads/{id}/call-logs',               [LeadController::class, 'storeCallLog']);

    // Lead call logs & status history (standalone endpoints)
    Route::get('lead-call-logs',        [LeadController::class, 'callLogs']);
    Route::post('leads/call-logs',      [LeadController::class, 'storeCallLogFromBody']);
    Route::get('lead-status-history',   [LeadController::class, 'statusHistory']);
    Route::post('lead-status-history',  [LeadController::class, 'storeStatusHistory']);

    // App Settings
    Route::get('app-settings',        [AppSettingsController::class, 'index']);
    Route::put('app-settings/{key}',  [AppSettingsController::class, 'update']);

    // Dashboard stats
    Route::get('admin/dashboard-stats',  [AdminDashboardController::class, 'stats']);
    Route::get('parent/dashboard-stats', [ParentDashboardController::class, 'stats']);
    Route::get('parent/children',        [ParentDashboardController::class, 'children']);

    // Admin user info (for messaging)
    Route::get('admin-user', [AuthController::class, 'adminUser']);

    // ── Admin-only routes ─────────────────────────────────────────────────────
    Route::middleware('role:admin,teacher')->group(function () {
        Route::post('admin/create-student', CreateStudentController::class);
    });

    Route::middleware('role:admin')->group(function () {
        Route::post('admin/create-user',    AdminCreateUserController::class);
        Route::post('admin/full-reset',     FullResetController::class);
        Route::delete('admin/factory-reset', FullResetController::class);
    });
});
