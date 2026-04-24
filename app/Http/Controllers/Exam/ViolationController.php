<?php

namespace App\Http\Controllers\Exam;

use App\Events\ViolationDetected;
use App\Http\Controllers\Controller;
use App\Models\Participant;
use Illuminate\Http\Request;

class ViolationController extends Controller
{
    /**
     * Definisi tipe pelanggaran dan skornya
     * Ini menjadi satu-satunya sumber kebenaran (single source of truth)
     */
    private const VIOLATIONS = [
        'tab_switch'        => ['score' => 1, 'label' => 'Pindah Tab / Minimize Browser'],
        'window_blur'       => ['score' => 2, 'label' => 'Meninggalkan Jendela Ujian > 30 Detik'],
        'copy_text'         => ['score' => 1, 'label' => 'Menyalin Teks Soal'],
        'screenshot'        => ['score' => 1, 'label' => 'Menekan Tombol ScreenShot (PrintScreen)'],
        'shortcut_blocked'  => ['score' => 2, 'label' => 'Mencoba Membuka DevTools (F12 / Ctrl+Shift+I)'],
    ];

    /**
     * Terima laporan pelanggaran dari exam-monitor.js
     */
    public function store(Request $request)
    {
        /** @var Participant $participant */
        $participant = $request->attributes->get('participant');

        // Jika sudah selesai/blocked, abaikan
        if (!in_array($participant->status, ['ongoing'])) {
            return response()->json(['success' => false, 'message' => 'Sesi tidak aktif.']);
        }

        $validated = $request->validate([
            'type'     => ['required', 'string', 'in:' . implode(',', array_keys(self::VIOLATIONS))],
            'metadata' => ['nullable', 'array'],
        ]);

        $violationType = $validated['type'];
        $violationDef  = self::VIOLATIONS[$violationType];
        $score         = $violationDef['score'];

        // Catat pelanggaran (method di model juga handle auto-block)
        $log = $participant->addViolation($violationType, $score, $validated['metadata'] ?? []);

        // Refresh untuk dapat data terbaru
        $participant->refresh();

        // Broadcast ke admin monitoring (real-time)
        event(new ViolationDetected($participant, $log));

        $isBlocked = $participant->is_blocked;

        return response()->json([
            'success'         => true,
            'violation_score' => $participant->violation_score,
            'max_score'       => $participant->exam->max_violation_score,
            'is_blocked'      => $isBlocked,
            'redirect'        => $isBlocked ? route('exam.blocked') : null,
            'message'         => $isBlocked
                ? 'Anda telah diblokir karena melebihi batas pelanggaran.'
                : "Peringatan: {$violationDef['label']} (+{$score} poin)",
        ]);
    }

    /** Daftar tipe pelanggaran (untuk referensi JS) */
    public static function getViolationTypes(): array
    {
        return self::VIOLATIONS;
    }
}