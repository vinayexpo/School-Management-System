<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'phone', 'email', 'class_interested', 'status', 'assigned_to', 'notes', 'source'];

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function callLogs()
    {
        return $this->hasMany(LeadCallLog::class);
    }

    public function statusHistory()
    {
        return $this->hasMany(LeadStatusHistory::class);
    }
}
