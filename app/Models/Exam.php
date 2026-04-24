<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Exam extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'admin_id', 'title', 'description', 'duration_minutes',
        'max_violation_score', 'question_count', 'shuffle_questions',
        'shuffle_choices', 'passing_grade', 'status',
        'starts_at', 'ends_at',
    ];

    protected $casts = [
        'shuffle_questions'   => 'boolean',
        'shuffle_choices'     => 'boolean',
        'starts_at'           => 'datetime',
        'ends_at'             => 'datetime',
    ];

    // ── Scopes ────────────────────────────────────────────────
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    // ── Relationships ─────────────────────────────────────────
    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function questions()
    {
        return $this->hasMany(Question::class)->orderBy('order');
    }

    /** Satu passcode per ujian */
    public function passcode()
    {
        return $this->hasOne(Passcode::class);
    }

    /** Alias untuk withCount() compatibility */
    public function passcodes()
    {
        return $this->hasMany(Passcode::class);
    }

    public function participants()
    {
        return $this->hasMany(Participant::class);
    }

    // ── Helpers ───────────────────────────────────────────────
    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function getActiveParticipantsCount(): int
    {
        return $this->participants()->where('status', 'ongoing')->count();
    }
}