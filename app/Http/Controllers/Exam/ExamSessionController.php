<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\Participant;
use App\Models\Question;
use Illuminate\Http\Request;

class ExamSessionController extends Controller
{
    /** Mulai ujian — persiapkan urutan soal */
    public function start(Request $request)
    {
        /** @var Participant $participant */
        $participant = $request->attributes->get('participant');
        $exam        = $participant->exam;

        // Jika sudah ongoing, lanjutkan dari soal terakhir
        if ($participant->status === 'ongoing') {
            return redirect()->route('exam.question', ['index' => $participant->last_question_index]);
        }

        // Ambil soal
        $questionQuery = $exam->questions()->pluck('id')->toArray();

        // Batasi jumlah soal jika dikonfigurasi
        if ($exam->question_count && $exam->question_count < count($questionQuery)) {
            $questionQuery = array_slice($questionQuery, 0, $exam->question_count);
        }

        // Acak soal jika diaktifkan
        if ($exam->shuffle_questions) {
            shuffle($questionQuery);
        }

        if (empty($questionQuery)) {
            return redirect()->route('exam.enter')
                ->withErrors(['session' => 'Ujian ini belum memiliki soal.']);
        }

        // Simpan urutan soal & mulai ujian
        $participant->update([
            'status'         => 'ongoing',
            'question_order' => $questionQuery,
            'started_at'     => now(),
            'total_questions'=> count($questionQuery),
        ]);

        return redirect()->route('exam.question', ['index' => 0]);
    }

    /** Tampilkan satu soal */
    public function question(Request $request, int $index)
    {
        /** @var Participant $participant */
        $participant = $request->attributes->get('participant');
        $exam        = $participant->exam;
        $order       = $participant->question_order ?? [];

        // Validasi index
        if ($index < 0 || $index >= count($order)) {
            return redirect()->route('exam.question', ['index' => 0]);
        }

        // Update posisi terakhir
        $participant->update(['last_question_index' => $index]);

        // Ambil soal
        $questionId = $order[$index];
        $question   = Question::with('options')->findOrFail($questionId);

        // Acak pilihan jika diaktifkan
        if ($exam->shuffle_choices && $question->options->isNotEmpty()) {
            $question->setRelation('options', $question->options->shuffle());
        }

        // Jawaban yang sudah ada (untuk prefill)
        $existingAnswer = $participant->answers()
            ->where('question_id', $question->id)
            ->first();

        // Status jawaban semua soal (untuk navigasi)
        $answeredIds = $participant->answers()->pluck('question_id')->toArray();

        $remaining = $participant->getRemainingSeconds();

        return view('exam.question', compact(
            'exam', 'participant', 'question', 'index',
            'order', 'existingAnswer', 'answeredIds', 'remaining'
        ));
    }

    /**
     * Heartbeat — ping dari browser setiap 10 detik
     * Memperbarui "waktu online" dan mengembalikan status terkini
     */
    public function heartbeat(Request $request)
    {
        /** @var Participant $participant */
        $participant = $request->attributes->get('participant');

        $remaining = $participant->getRemainingSeconds();

        // Auto submit jika waktu habis
        if ($remaining <= 0 && $participant->status === 'ongoing') {
            app(SubmitController::class)->autoSubmit($participant);
            return response()->json(['status' => 'submitted', 'redirect' => route('exam.result')]);
        }

        return response()->json([
            'status'           => $participant->status,
            'remaining_seconds'=> $remaining,
            'violation_score'  => $participant->violation_score,
            'max_violation'    => $participant->exam->max_violation_score,
            'is_blocked'       => $participant->is_blocked,
        ]);
    }
}