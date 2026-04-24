<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\Participant;
use App\Models\ParticipantAnswer;
use App\Models\Question;
use Illuminate\Http\Request;

class AnswerController extends Controller
{
    /**
     * Simpan atau update jawaban peserta
     * Dipanggil via AJAX setiap kali peserta memilih/menulis jawaban
     */
    public function store(Request $request)
    {
        /** @var Participant $participant */
        $participant = $request->attributes->get('participant');

        $validated = $request->validate([
            'question_id'        => ['required', 'integer', 'exists:questions,id'],
            'selected_option_id' => ['nullable', 'integer', 'exists:question_options,id'],
            'answer_text'        => ['nullable', 'string', 'max:5000'],
        ]);

        $question = Question::with('correctOption')->findOrFail($validated['question_id']);

        // Pastikan soal ini memang bagian dari ujian peserta
        if (!in_array($question->id, $participant->question_order ?? [])) {
            return response()->json(['success' => false, 'message' => 'Soal tidak valid.'], 422);
        }

        // Tentukan apakah jawaban benar (null untuk essay — perlu penilaian manual)
        $isCorrect    = null;
        $pointsEarned = 0;

        if (in_array($question->type, ['multiple_choice', 'true_false'])) {
            if ($validated['selected_option_id']) {
                $isCorrect    = $question->correctOption?->id === (int) $validated['selected_option_id'];
                $pointsEarned = $isCorrect ? $question->points : 0;
            }
        }
        // Essay: is_correct & points tetap null/0 sampai dinilai admin

        // Upsert jawaban
        ParticipantAnswer::updateOrCreate(
            [
                'participant_id' => $participant->id,
                'question_id'    => $question->id,
            ],
            [
                'selected_option_id' => $validated['selected_option_id'] ?? null,
                'answer_text'        => $validated['answer_text'] ?? null,
                'is_correct'         => $isCorrect,
                'points_earned'      => $pointsEarned,
            ]
        );

        // Hitung jumlah soal yang sudah dijawab
        $answeredCount = $participant->answers()->count();
        $totalCount    = count($participant->question_order ?? []);

        return response()->json([
            'success'        => true,
            'answered_count' => $answeredCount,
            'total_count'    => $totalCount,
        ]);
    }
}