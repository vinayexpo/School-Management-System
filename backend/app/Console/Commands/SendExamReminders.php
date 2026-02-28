<?php

namespace App\Console\Commands;

use App\Models\Notification;
use App\Models\WeeklyExam;
use App\Models\Exam;
use App\Models\UserRole;
use App\Models\Teacher;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendExamReminders extends Command
{
    protected $signature = 'notifications:send-exam-reminders';
    protected $description = 'Send exam reminder notifications (competitive and regular exams)';

    public function handle(): void
    {
        $today = Carbon::today();
        $threeDaysLater = $today->copy()->addDays(3);
        $yesterday = $today->copy()->subDay();
        $totalInserted = 0;

        // ===== 1. COMPETITIVE EXAMS (weekly_exams with syllabus_type = 'competitive') =====
        $compExams = WeeklyExam::with(['class', 'subject'])
            ->where('syllabus_type', 'competitive')
            ->whereBetween('exam_date', [$today->toDateString(), $threeDaysLater->toDateString()])
            ->get();

        foreach ($compExams as $exam) {
            $daysLeft = $today->diffInDays(Carbon::parse($exam->exam_date), false);
            if ($daysLeft > 3) continue;
            $daysText = $daysLeft === 0 ? 'today' : ($daysLeft === 1 ? 'tomorrow' : "in {$daysLeft} days");
            $className = $exam->class ? "{$exam->class->name}-{$exam->class->section}" : '';
            $subjectName = $exam->subject?->name ?? '';
            $dedupKey = "comp_{$exam->id}_{$daysLeft}d";

            $userIds = $this->getTargetUserIds($exam->class_id);
            $totalInserted += $this->insertNotifications(
                $userIds,
                '🏆 Competitive Exam Reminder',
                "{$exam->exam_title} ({$subjectName}, Class {$className}) is {$daysText} at {$exam->exam_time} [{$dedupKey}]",
                'competitive_exam',
                "/admin/weekly-exams?exam={$exam->id}",
                $dedupKey
            );
        }

        // ===== 2. REGULAR EXAMS =====
        $regularExams = Exam::with(['class', 'subject'])
            ->whereBetween('exam_date', [$today->toDateString(), $threeDaysLater->toDateString()])
            ->get();

        foreach ($regularExams as $exam) {
            if (!$exam->exam_date || !$exam->class_id) continue;
            $daysLeft = $today->diffInDays(Carbon::parse($exam->exam_date), false);
            if ($daysLeft > 3) continue;
            $daysText = $daysLeft === 0 ? 'today' : ($daysLeft === 1 ? 'tomorrow' : "in {$daysLeft} days");
            $className = $exam->class ? "{$exam->class->name}-{$exam->class->section}" : '';
            $subjectName = $exam->subject?->name ?? '';
            $timeStr = $exam->exam_time ? " at {$exam->exam_time}" : '';
            $dedupKey = "exam_{$exam->id}_{$daysLeft}d";

            $userIds = $this->getTargetUserIds($exam->class_id);
            $totalInserted += $this->insertNotifications(
                $userIds,
                '📝 Exam Reminder',
                "{$exam->name} ({$subjectName}, Class {$className}) is {$daysText}{$timeStr} [{$dedupKey}]",
                'exam_schedule',
                '/admin/exams',
                $dedupKey
            );
        }

        // ===== 3. EXAM FINISHED NOTIFICATIONS (yesterday's exams) =====
        $finishedRegular = Exam::with(['class', 'subject'])
            ->whereDate('exam_date', $yesterday->toDateString())
            ->get();

        foreach ($finishedRegular as $exam) {
            if (!$exam->class_id) continue;
            $className = $exam->class ? "{$exam->class->name}-{$exam->class->section}" : '';
            $subjectName = $exam->subject?->name ?? '';
            $dedupKey = "examdone_{$exam->id}";

            $userIds = $this->getTargetUserIds($exam->class_id);
            $totalInserted += $this->insertNotifications(
                $userIds,
                '✅ Exam Completed',
                "{$exam->name} ({$subjectName}, Class {$className}) has been completed [{$dedupKey}]",
                'exam_schedule',
                '/admin/exams',
                $dedupKey
            );
        }

        $finishedComp = WeeklyExam::with(['class', 'subject'])
            ->where('syllabus_type', 'competitive')
            ->whereDate('exam_date', $yesterday->toDateString())
            ->get();

        foreach ($finishedComp as $exam) {
            $className = $exam->class ? "{$exam->class->name}-{$exam->class->section}" : '';
            $subjectName = $exam->subject?->name ?? '';
            $dedupKey = "compdone_{$exam->id}";

            $userIds = $this->getTargetUserIds($exam->class_id);
            $totalInserted += $this->insertNotifications(
                $userIds,
                '✅ Competitive Exam Completed',
                "{$exam->exam_title} ({$subjectName}, Class {$className}) has been completed [{$dedupKey}]",
                'competitive_exam',
                '/admin/weekly-exams',
                $dedupKey
            );
        }

        $this->info("Inserted {$totalInserted} notifications.");
    }

    private function getTargetUserIds(?string $classId): array
    {
        $userIds = [];

        // Admins
        $adminIds = UserRole::where('role', 'admin')->pluck('user_id')->toArray();
        $userIds = array_merge($userIds, $adminIds);

        // Teachers
        $teacherIds = Teacher::pluck('user_id')->toArray();
        $userIds = array_merge($userIds, $teacherIds);

        // Parents of students in the class
        if ($classId) {
            $parentUserIds = \App\Models\Student::where('class_id', $classId)
                ->with('parents.user')
                ->get()
                ->flatMap(fn($s) => $s->parents->pluck('user_id'))
                ->filter()
                ->toArray();
            $userIds = array_merge($userIds, $parentUserIds);
        }

        return array_values(array_unique($userIds));
    }

    private function insertNotifications(
        array $userIds,
        string $title,
        string $message,
        string $type,
        string $link,
        string $dedupKey
    ): int {
        // Check existing to avoid duplicates
        $existingUserIds = Notification::where('type', $type)
            ->where('message', 'like', "%{$dedupKey}%")
            ->pluck('user_id')
            ->toArray();

        $newUserIds = array_diff($userIds, $existingUserIds);
        if (empty($newUserIds)) return 0;

        $now = now();
        $notifications = array_map(fn($uid) => [
            'id'         => \Illuminate\Support\Str::uuid(),
            'user_id'    => $uid,
            'title'      => $title,
            'message'    => $message,
            'type'       => $type,
            'link'       => $link,
            'is_read'    => false,
            'created_at' => $now,
            'updated_at' => $now,
        ], $newUserIds);

        // Insert in batches of 100
        $inserted = 0;
        foreach (array_chunk($notifications, 100) as $batch) {
            Notification::insert($batch);
            $inserted += count($batch);
        }
        return $inserted;
    }
}
