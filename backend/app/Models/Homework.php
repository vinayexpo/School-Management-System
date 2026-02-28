<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Homework extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['class_id', 'subject_id', 'title', 'description', 'due_date', 'attachment_url', 'created_by'];

    protected $casts = ['due_date' => 'date'];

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
        return $this->belongsTo(Teacher::class, 'created_by');
    }
}
