<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Complaint extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['submitted_by', 'subject', 'description', 'status', 'response'];

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}
