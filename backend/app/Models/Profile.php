<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    use HasUuids;

    protected $fillable = ['user_id', 'full_name', 'phone', 'email', 'photo_url'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
