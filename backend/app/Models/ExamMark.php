<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ExamMark extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['exam_id', 'student_id', 'marks_obtained', 'grade', 'remarks'];

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
