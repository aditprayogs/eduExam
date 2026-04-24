<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ParticipantAnswer extends Model
{
    protected $fillable = [
        'participant_id', 'question_id', 'selected_option_id',
        'answer_text', 'is_correct', 'points_earned', 'essay_score_note',
    ];

    protected $casts = ['is_correct' => 'boolean'];

    public function participant() { return $this->belongsTo(Participant::class); }
    public function question()    { return $this->belongsTo(Question::class); }
    public function selectedOption() { return $this->belongsTo(QuestionOption::class, 'selected_option_id'); }
}