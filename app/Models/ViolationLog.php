<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViolationLog extends Model
{
    protected $fillable = [
        'participant_id', 'violation_type', 'score_added',
        'total_score_after', 'metadata', 'occurred_at',
    ];

    protected $casts = [
        'metadata'    => 'array',
        'occurred_at' => 'datetime',
    ];

    // Label ramah untuk tiap tipe
    public static array $labels = [
        'tab_switch'        => 'Pindah Tab',
        'window_blur'       => 'Keluar Jendela > 20 detik',
        'devtools'          => 'Membuka DevTools',
        'copy_text'         => 'Menyalin Teks',
        'resize_suspicious' => 'Resize Layar Mencurigakan',
        'screenshot'        => 'Screenshot (PrintScreen)',
        'shortcut_blocked'  => 'Keyboard Shortcut Mencurigakan',
    ];

    public function getLabelAttribute(): string
    {
        return self::$labels[$this->violation_type] ?? $this->violation_type;
    }

    public function participant()
    {
        return $this->belongsTo(Participant::class);
    }
}