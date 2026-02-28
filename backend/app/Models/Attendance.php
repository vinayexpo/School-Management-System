<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['student_id', 'date', 'session', 'status', 'reason', 'marked_by'];

    protected $casts = [
        'date' => 'date',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function markedByTeacher()
    {
        return $this->belongsTo(Teacher::class, 'marked_by');
    }
}
