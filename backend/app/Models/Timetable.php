<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Timetable extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'class_id', 'day_of_week', 'period_number', 'start_time', 'end_time',
        'subject_id', 'teacher_id', 'is_published',
    ];

    public function classes()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function subjects()
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }
}
