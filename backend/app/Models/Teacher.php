<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use App\Models\Profile;
use App\Models\User;

class Teacher extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id', 'teacher_id', 'qualification', 'subjects', 'joining_date', 'status',
    ];

    protected $casts = [
        'subjects' => 'array',
        'joining_date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function profiles()
    {
        return $this->hasOneThrough(
            Profile::class,
            User::class,
            'id',       // foreign key on User that matches Teacher.user_id
            'user_id',  // foreign key on Profile that matches User.id
            'user_id',  // local key on Teacher
            'id'        // local key on User
        );
    }

    public function classes()
    {
        return $this->belongsToMany(ClassModel::class, 'teacher_classes', 'teacher_id', 'class_id');
    }

    public function assignedClasses()
    {
        return $this->hasMany(ClassModel::class, 'class_teacher_id');
    }

    public function syllabusMap()
    {
        return $this->hasMany(TeacherSyllabusMap::class);
    }
}
