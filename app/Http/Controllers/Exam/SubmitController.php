<?php

namespace App\Http\Controllers\Exam;

use App\Events\ParticipantStatusUpdated;
use App\Http\Controllers\Controller;
use App\Models\Participant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SubmitController extends Controller
{
    /** Submit manual oleh peserta */
    public function submit(Request $request)
    {
        /** @var Participant $participant */
        $participant = $request->attributes->get('participant');

        if ($participant->status !== 'ongoing') {
            return redirect()->route('exam.result');
        }

        $this->processSubmit($participant, 'manual');
        $participant->refresh();
        event(new ParticipantStatusUpdated($participant));

        return redirect()->route('exam.result');
    }

    /** Halaman hasil setelah submit */
    public function result(Request $request)
    {
        $token = session('participant_token');

        if (!$token) {
            return redirect()->route('exam.enter');
        }

        $participant = Participant::with('exam')
            ->where('session_token', $token)
            ->whereIn('status', ['completed', 'blocked'])
            ->first();

        if (!$participant) {
            return redirect()->route('exam.enter');
        }

        // Jawaban detail (hanya tampilkan jika ujian sudah closed atau admin mengizinkan)
        $showAnswers = $participant->exam->status === 'closed';
        $answers     = null;

        if ($showAnswers) {
            $answers = $participant->answers()
                ->with(['question', 'selectedOption'])
                ->get();
        }

        return view('exam.result', compact('participant', 'showAnswers', 'answers'));
    }

    /**
     * Auto-submit — dipanggil dari middleware/heartbeat saat waktu habis
     * Public agar bisa dipanggil dari ExamSessionController & middleware
     */
    public function autoSubmit(Participant $participant, string $reason = 'time_up'): void
    {
        if ($participant->status !== 'ongoing') return;
        $this->processSubmit($participant, $reason);
        $participant->refresh();
        event(new ParticipantStatusUpdated($participant));
    }

    // ── Private ───────────────────────────────────────────────────────────

    private function processSubmit(Participant $participant, string $trigger): void
    {
        DB::transaction(function () use ($participant, $trigger) {
            $exam    = $participant->exam;
            $answers = $participant->answers()->with('question')->get();

            // Hitung skor (khusus soal non-essay yang sudah punya is_correct)
            $totalPoints  = 0;
            $earnedPoints = 0;

            foreach ($answers as $answer) {
                // Hanya hitung soal yang ada di question_order peserta ini
                if (!in_array($answer->question_id, $participant->question_order ?? [])) continue;

                $totalPoints  += $answer->question->points;
                $earnedPoints += $answer->points_earned;
            }

            // Hitung poin maksimal dari semua soal yang ditampilkan
            $questionIds       = $participant->question_order ?? [];
            $maxPossiblePoints = \App\Models\Question::whereIn('id', $questionIds)->sum('points');

            $score    = $maxPossiblePoints > 0
                ? round(($earnedPoints / $maxPossiblePoints) * 100, 2)
                : 0;

            // Hitung apakah lulus (essay yang belum dinilai dianggap 0 dulu)
            $isPassed = $score >= $exam->passing_grade;

            // Jika masih ada essay belum dinilai, is_passed = null (pending)
            $hasUnscoredEssay = $answers->where('is_correct', null)
                ->filter(fn($a) => $a->question->type === 'essay')
                ->isNotEmpty();

            $participant->update([
                'status'          => $participant->is_blocked ? 'blocked' : 'completed',
                'submitted_at'    => now(),
                'score'           => $score,
                'is_passed'       => $hasUnscoredEssay ? null : $isPassed,
                'total_correct'   => $answers->where('is_correct', true)->count(),
                'total_questions' => count($questionIds),
            ]);
        });
    }
}