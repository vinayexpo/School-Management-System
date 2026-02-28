<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class SettingsAuditLog extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['setting_key', 'old_value', 'new_value', 'changed_by'];

    protected $casts = ['old_value' => 'array', 'new_value' => 'array'];
}
