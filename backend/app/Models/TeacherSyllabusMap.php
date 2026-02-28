<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class TeacherSyllabusMap extends Model
{
    use HasUuids;

    protected $fillable = ['teacher_id', 'syllabus_id', 'status'];

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    public function syllabus()
    {
        return $this->belongsTo(Syllabus::class);
    }
}
