<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['name', 'class_id', 'subject_id', 'exam_cycle_id', 'exam_date', 'exam_time', 'max_marks'];

    protected $casts = ['exam_date' => 'date'];

    public function classes()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function subjects()
    {
        return $this->belongsTo(Subject::class);
    }

    public function examCycle()
    {
        return $this->belongsTo(ExamCycle::class);
    }

    public function marks()
    {
        return $this->hasMany(ExamMark::class);
    }
}
