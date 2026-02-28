<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    use HasUuids;

    protected $fillable = [
        'admission_number', 'login_id', 'full_name', 'photo_url', 'date_of_birth',
        'class_id', 'user_id', 'address', 'blood_group', 'parent_name', 'parent_phone',
        'emergency_contact', 'emergency_contact_name', 'status',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
    ];

    public function classes()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function parents()
    {
        return $this->belongsToMany(ParentModel::class, 'student_parents', 'student_id', 'parent_id')
            ->withPivot('relationship');
    }

    public function attendance()
    {
        return $this->hasMany(Attendance::class);
    }

    public function examMarks()
    {
        return $this->hasMany(ExamMark::class);
    }

    public function fees()
    {
        return $this->hasMany(Fee::class);
    }
}
