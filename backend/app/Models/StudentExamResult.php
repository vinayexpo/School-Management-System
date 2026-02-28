<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class StudentExamResult extends Model
{
    use HasUuids;

    protected $fillable = ['student_id', 'weekly_exam_id', 'total_marks', 'percentage', 'grade'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function weeklyExam()
    {
        return $this->belongsTo(WeeklyExam::class);
    }
}
