<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Participant extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_id', 'name', 'email', 'session_token',
        'question_order', 'started_at', 'submitted_at',
        'last_question_index', 'score', 'total_correct', 'total_questions',
        'is_passed', 'status', 'violation_score', 'is_blocked', 'block_reason',
    ];

    protected $casts = [
        'question_order' => 'array',
        'started_at'     => 'datetime',
        'submitted_at'   => 'datetime',
        'is_passed'      => 'boolean',
        'is_blocked'     => 'boolean',
        'score'          => 'decimal:2',
    ];

    // ── Relationships ─────────────────────────────────────────
    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function answers()
    {
        return $this->hasMany(ParticipantAnswer::class);
    }

    public function violationLogs()
    {
        return $this->hasMany(ViolationLog::class)->orderBy('occurred_at');
    }

    // ── Helpers ───────────────────────────────────────────────
    public static function generateToken(): string
    {
        return hash('sha256', Str::random(64) . time());
    }

    public function addViolation(string $type, int $score, array $metadata = []): ViolationLog
    {
        $this->increment('violation_score', $score);
        $this->refresh();

        $log = ViolationLog::create([
            'participant_id'    => $this->id,
            'violation_type'    => $type,
            'score_added'       => $score,
            'total_score_after' => $this->violation_score,
            'metadata'          => $metadata ?: null,
            'occurred_at'       => now(),
        ]);

        if ($this->violation_score >= $this->exam->max_violation_score) {
            $this->block('Skor pelanggaran melebihi batas maksimal.');
        }

        return $log;
    }

    public function block(string $reason = ''): void
    {
        $this->update([
            'is_blocked'   => true,
            'status'       => 'blocked',
            'block_reason' => $reason,
            'submitted_at' => $this->submitted_at ?? now(),
        ]);
    }

    /**
     * Buka blokir peserta — progres & jawaban tetap ada,
     * peserta bisa lanjut dari soal terakhir.
     */
    public function unblock(): void
    {
        $this->update([
            'is_blocked'   => false,
            'status'       => 'ongoing',  // langsung ongoing, bukan waiting
            'block_reason' => null,
            'submitted_at' => null,       // reset submitted agar tidak ke result
        ]);
    }

    public function getRemainingSeconds(): int
    {
        if (!$this->started_at) return 0;
        $elapsed = now()->diffInSeconds($this->started_at);
        $total   = $this->exam->duration_minutes * 60;
        return max(0, $total - $elapsed);
    }

    public function isTimeUp(): bool
    {
        return $this->getRemainingSeconds() <= 0;
    }
}