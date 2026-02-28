<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class LeadCallLog extends Model
{
    use HasUuids;

    protected $fillable = ['lead_id', 'called_by', 'notes', 'next_follow_up'];

    protected $casts = ['next_follow_up' => 'date'];

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }
}
