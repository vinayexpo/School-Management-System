<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class StudentReport extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['student_id', 'category', 'description', 'severity', 'parent_visible', 'created_by'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class, 'created_by');
    }
}
