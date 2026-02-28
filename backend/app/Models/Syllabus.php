<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Syllabus extends Model
{
    use HasUuids;

    protected $table = 'syllabus';

    protected $fillable = ['class_id', 'subject_id', 'chapter_name', 'topics', 'order'];

    protected $casts = ['topics' => 'array'];

    public function classes()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function subjects()
    {
        return $this->belongsTo(Subject::class);
    }

    public function schedule()
    {
        return $this->hasMany(SyllabusSchedule::class);
    }

    public function teacherMap()
    {
        return $this->hasMany(TeacherSyllabusMap::class);
    }
}
