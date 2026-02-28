<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class WeeklyExam extends Model
{
    use HasUuids;

    protected $fillable = [
        'exam_title', 'class_id', 'subject_id', 'exam_date', 'exam_time',
        'total_marks', 'syllabus_type', 'exam_type_label',
    ];

    protected $casts = ['exam_date' => 'date'];

    public function classes()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function subjects()
    {
        return $this->belongsTo(Subject::class);
    }

    public function syllabus()
    {
        return $this->belongsToMany(Syllabus::class, 'weekly_exam_syllabus', 'weekly_exam_id', 'syllabus_id');
    }

    public function results()
    {
        return $this->hasMany(StudentExamResult::class);
    }
}
