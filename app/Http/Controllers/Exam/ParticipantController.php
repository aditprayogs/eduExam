<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\Participant;
use App\Models\Passcode;
use Illuminate\Http\Request;

class ParticipantController extends Controller
{
    /** Halaman masuk ujian */
    public function enter()
    {
        // Jika sudah punya sesi aktif, redirect sesuai status
        if (session('participant_token')) {
            $participant = Participant::where('session_token', session('participant_token'))->first();
            if ($participant) {
                return match($participant->status) {
                    'ongoing'   => redirect()->route('exam.question', ['index' => $participant->last_question_index]),
                    'completed' => redirect()->route('exam.result'),
                    'blocked'   => redirect()->route('exam.blocked'),
                    default     => redirect()->route('exam.start'),
                };
            }
        }

        return view('exam.enter');
    }

    /** Verifikasi passcode ujian dan data diri peserta */
    public function verify(Request $request)
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255'],
            'passcode' => ['required', 'string'],
        ], [
            'name.required'     => 'Nama wajib diisi.',
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'passcode.required' => 'Kode ujian wajib diisi.',
        ]);

        // Cari passcode ujian (case-insensitive, 1 per ujian)
        $passcode = Passcode::with('exam')
            ->where('code', strtoupper(trim($validated['passcode'])))
            ->first();

        if (!$passcode) {
            return back()->withInput()->withErrors(['passcode' => 'Kode ujian tidak ditemukan.']);
        }

        if (!$passcode->is_active) {
            return back()->withInput()->withErrors(['passcode' => 'Kode ujian ini sudah dinonaktifkan.']);
        }

        if ($passcode->expires_at && $passcode->expires_at->isPast()) {
            return back()->withInput()->withErrors(['passcode' => 'Kode ujian sudah kedaluwarsa.']);
        }

        $exam = $passcode->exam;

        if (!$exam->isActive()) {
            return back()->withInput()->withErrors(['passcode' => 'Ujian belum dibuka atau sudah ditutup.']);
        }

        // Cek apakah peserta dengan email ini sudah pernah join ujian ini
        $existing = Participant::where('exam_id', $exam->id)
            ->where('email', strtolower(trim($validated['email'])))
            ->first();

        if ($existing) {
            // Peserta terblokir — tidak bisa masuk
            if ($existing->is_blocked) {
                return back()->withInput()->withErrors([
                    'passcode' => 'Akses Anda ke ujian ini diblokir. Hubungi pengawas/admin untuk membukanya.',
                ]);
            }

            // Ujian sudah selesai — tampilkan hasil
            if ($existing->status === 'completed') {
                session(['participant_token' => $existing->session_token]);
                return redirect()->route('exam.result');
            }

            // Sudah ongoing atau waiting — lanjutkan sesi yang sama
            session(['participant_token' => $existing->session_token]);

            return $existing->status === 'ongoing'
                ? redirect()->route('exam.question', ['index' => $existing->last_question_index])
                : redirect()->route('exam.start');
        }

        // Peserta baru — buat record
        $participant = Participant::create([
            'exam_id'       => $exam->id,
            'name'          => trim($validated['name']),
            'email'         => strtolower(trim($validated['email'])),
            'status'        => 'waiting',
            'session_token' => Participant::generateToken(),
        ]);

        session(['participant_token' => $participant->session_token]);

        return redirect()->route('exam.start');
    }

    /** Halaman terblokir */
    public function blocked()
    {
        $token       = session('participant_token');
        $participant = null;

        if ($token) {
            $participant = Participant::with('exam')
                ->where('session_token', $token)
                ->first();

            // Jika admin sudah unblock, redirect ke soal
            if ($participant && !$participant->is_blocked && $participant->status === 'ongoing') {
                return redirect()->route('exam.question', ['index' => $participant->last_question_index]);
            }
        }

        return view('exam.blocked', compact('participant'));
    }

    /**
     * Endpoint polling untuk halaman blocked — cek apakah sudah dibuka blokirnya.
     * Tidak memerlukan participant.session middleware.
     */
    public function pollStatus()
    {
        $token = session('participant_token');

        if (!$token) {
            return response()->json(['status' => 'no_session']);
        }

        $participant = Participant::where('session_token', $token)->first();

        if (!$participant) {
            return response()->json(['status' => 'not_found']);
        }

        // Masih diblokir
        if ($participant->is_blocked) {
            return response()->json(['status' => 'blocked']);
        }

        // Sudah dibuka blokirnya → peserta bisa lanjut
        if ($participant->status === 'ongoing') {
            return response()->json([
                'status'   => 'unblocked',
                'redirect' => route('exam.question', ['index' => $participant->last_question_index]),
            ]);
        }

        // Status lain (waiting, completed)
        return response()->json(['status' => $participant->status]);
    }
}