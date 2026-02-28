<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    use HasUuids;

    protected $fillable = ['question_paper_id', 'text', 'options', 'correct_answer', 'marks'];

    protected $casts = ['options' => 'array'];

    public function questionPaper()
    {
        return $this->belongsTo(QuestionPaper::class);
    }
}
