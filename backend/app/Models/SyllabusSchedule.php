<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class SyllabusSchedule extends Model
{
    use HasUuids;

    protected $fillable = ['syllabus_id', 'planned_date', 'completed_date', 'status'];

    protected $casts = [
        'planned_date' => 'date',
        'completed_date' => 'date',
    ];

    public function syllabus()
    {
        return $this->belongsTo(Syllabus::class);
    }
}
