<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class CertificateRequest extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['student_id', 'certificate_type', 'status', 'requested_by', 'approved_by'];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
