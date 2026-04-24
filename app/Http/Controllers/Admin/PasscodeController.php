<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Passcode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PasscodeController extends Controller
{
    /** Halaman passcode ujian (1 per ujian) */
    public function index(Exam $exam)
    {
        $this->authorizeExam($exam);

        // Auto-generate jika belum ada passcode
        $passcode = $exam->passcode;
        if (!$passcode) {
            $passcode = Passcode::generateForExam($exam->id);
        }

        return view('admin.passcodes.index', compact('exam', 'passcode'));
    }

    /** Generate ulang (regenerate) passcode ujian */
    public function regenerate(Request $request, Exam $exam)
    {
        $this->authorizeExam($exam);

        $validated = $request->validate([
            'expires_at' => ['nullable', 'date', 'after:now'],
        ], [
            'expires_at.after' => 'Waktu kedaluwarsa harus di masa depan.',
        ]);

        $passcode = Passcode::generateForExam($exam->id);

        if (!empty($validated['expires_at'])) {
            $passcode->update(['expires_at' => $validated['expires_at']]);
        }

        return back()->with('success', 'Kode ujian baru berhasil di-generate: <strong>' . $passcode->code . '</strong>');
    }

    /** Toggle aktif/nonaktif passcode */
    public function toggleActive(Exam $exam)
    {
        $this->authorizeExam($exam);

        $passcode = $exam->passcode;
        if (!$passcode) {
            return back()->with('error', 'Passcode tidak ditemukan.');
        }

        $passcode->update(['is_active' => !$passcode->is_active]);

        $status = $passcode->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Kode ujian berhasil {$status}.");
    }

    /** Update expires_at */
    public function updateExpiry(Request $request, Exam $exam)
    {
        $this->authorizeExam($exam);

        $validated = $request->validate([
            'expires_at' => ['nullable', 'date'],
        ]);

        $passcode = $exam->passcode;
        if (!$passcode) {
            $passcode = Passcode::generateForExam($exam->id);
        }

        $passcode->update(['expires_at' => $validated['expires_at'] ?? null]);

        return back()->with('success', 'Masa berlaku kode ujian berhasil diperbarui.');
    }

    private function authorizeExam(Exam $exam): void
    {
        if ($exam->admin_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki akses ke ujian ini.');
        }
    }
}