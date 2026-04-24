<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Passcode extends Model
{
    use HasFactory;

    protected $fillable = ['exam_id', 'code', 'is_active', 'expires_at'];

    protected $casts = [
        'is_active'  => 'boolean',
        'expires_at' => 'datetime',
    ];

    // ── Relationships ─────────────────────────────────────────
    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function participants()
    {
        return $this->hasMany(Participant::class, 'exam_id', 'exam_id');
    }

    // ── Helpers ───────────────────────────────────────────────

    /**
     * Generate satu passcode unik untuk sebuah ujian.
     * Jika ujian sudah punya passcode, hapus dulu.
     */
    public static function generateForExam(int $examId): self
    {
        // Hapus passcode lama jika ada
        self::where('exam_id', $examId)->delete();

        do {
            $code = strtoupper(Str::random(4) . '-' . Str::random(4));
        } while (self::where('code', $code)->exists());

        return self::create([
            'exam_id'   => $examId,
            'code'      => $code,
            'is_active' => true,
        ]);
    }

    public function isValid(): bool
    {
        if (!$this->is_active) return false;
        if ($this->expires_at && $this->expires_at->isPast()) return false;
        return true;
    }
}