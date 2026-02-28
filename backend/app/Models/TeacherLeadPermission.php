<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class TeacherLeadPermission extends Model
{
    use HasUuids;

    protected $fillable = ['teacher_id', 'can_view', 'can_edit'];

    public function teacher()
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
