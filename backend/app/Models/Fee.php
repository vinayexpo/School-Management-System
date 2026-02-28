<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Fee extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'student_id', 'fee_type', 'amount', 'due_date', 'paid_amount',
        'payment_status', 'receipt_number', 'paid_at',
    ];

    protected $casts = [
        'due_date' => 'date',
        'paid_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}
