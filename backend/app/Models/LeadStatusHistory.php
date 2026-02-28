<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class LeadStatusHistory extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['lead_id', 'old_status', 'new_status', 'changed_by'];

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }
}
