<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_id', 'type', 'question_text', 'image_path',
        'points', 'order', 'essay_answer_key',
    ];

    // ── Relationships ─────────────────────────────────────────
    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function options()
    {
        return $this->hasMany(QuestionOption::class)->orderBy('order');
    }

    public function correctOption()
    {
        return $this->hasOne(QuestionOption::class)->where('is_correct', true);
    }

    public function participantAnswers()
    {
        return $this->hasMany(ParticipantAnswer::class);
    }

    // ── Helpers ───────────────────────────────────────────────
    public function isMultipleChoice(): bool
    {
        return $this->type === 'multiple_choice';
    }

    public function isTrueFalse(): bool
    {
        return $this->type === 'true_false';
    }

    public function isEssay(): bool
    {
        return $this->type === 'essay';
    }
}