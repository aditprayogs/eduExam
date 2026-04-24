<?php

namespace App\Http\Middleware;

use App\Models\Participant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureParticipantSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = session('participant_token');

        // Tidak ada token sesi
        if (!$token) {
            return redirect()->route('exam.enter')
                ->withErrors(['session' => 'Sesi tidak valid. Silakan masuk kembali.']);
        }

        // Token tidak ditemukan di database
        $participant = Participant::with('exam')
            ->where('session_token', $token)
            ->first();

        if (!$participant) {
            session()->forget('participant_token');
            return redirect()->route('exam.enter')
                ->withErrors(['session' => 'Sesi tidak ditemukan. Silakan masuk kembali.']);
        }

        // Peserta terblokir (is_blocked=true)
        if ($participant->is_blocked) {
            return redirect()->route('exam.blocked');
        }

        // Ujian sudah di-submit / selesai (status completed)
        // Catatan: exam.result sengaja diletakkan di LUAR middleware ini untuk menghindari redirect loop
        if ($participant->status === 'completed' && !$request->routeIs('exam.result')) {
            return redirect()->route('exam.result');
        }

        // Cek apakah waktu sudah habis
        if ($participant->status === 'ongoing' && $participant->isTimeUp()) {
            // Auto submit via job agar tidak blocking request
            \App\Jobs\AutoSubmitExam::dispatch($participant->id);
            return redirect()->route('exam.result');
        }

        // Inject ke request agar bisa diakses di controller
        $request->attributes->set('participant', $participant);
        app()->instance('participant', $participant);

        return $next($request);
    }
}