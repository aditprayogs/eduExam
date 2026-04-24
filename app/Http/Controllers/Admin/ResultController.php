<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Participant;
use App\Models\ParticipantAnswer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResultController extends Controller
{
    /** Daftar hasil semua peserta */
    public function index(Request $request, Exam $exam)
    {
        $this->authorizeExam($exam);

        $query = $exam->participants()
            ->whereIn('status', ['completed', 'blocked'])
            ->with('passcode');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn($q) => $q->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%"));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $results = $query->orderByDesc('score')->paginate(20)->withQueryString();

        $stats = [
            'total'       => $exam->participants()->whereIn('status', ['completed','blocked'])->count(),
            'passed'      => $exam->participants()->where('is_passed', true)->count(),
            'failed'      => $exam->participants()->where('is_passed', false)->whereNotNull('score')->count(),
            'avg_score'   => round($exam->participants()->whereNotNull('score')->avg('score'), 1),
            'highest'     => $exam->participants()->max('score'),
            'lowest'      => $exam->participants()->whereNotNull('score')->min('score'),
            'avg_violation' => round($exam->participants()->avg('violation_score'), 1),
        ];

        // Distribusi skor untuk chart (10 bucket)
        $distribution = $this->scoreDistribution($exam);

        return view('admin.results.index', compact('exam', 'results', 'stats', 'distribution'));
    }

    /** Detail hasil satu peserta */
    public function show(Exam $exam, Participant $participant)
    {
        $this->authorizeExam($exam);

        if ($participant->exam_id !== $exam->id) abort(404);

        $participant->load([
            'answers' => fn($q) => $q->with(['question.options', 'selectedOption']),
            'violationLogs',
        ]);

        return view('admin.results.show', compact('exam', 'participant'));
    }

    /** Penilaian manual essay */
    public function scoreEssay(Request $request, Exam $exam, Participant $participant)
    {
        $this->authorizeExam($exam);

        $validated = $request->validate([
            'answers'                    => ['required', 'array'],
            'answers.*.id'               => ['required', 'exists:participant_answers,id'],
            'answers.*.points_earned'    => ['required', 'integer', 'min:0'],
            'answers.*.essay_score_note' => ['nullable', 'string', 'max:500'],
        ]);

        foreach ($validated['answers'] as $item) {
            $answer = ParticipantAnswer::find($item['id']);

            if ($answer->participant_id !== $participant->id) continue;

            $answer->update([
                'points_earned'    => $item['points_earned'],
                'is_correct'       => $item['points_earned'] > 0,
                'essay_score_note' => $item['essay_score_note'] ?? null,
            ]);
        }

        // Hitung ulang skor total
        $this->recalculateScore($participant);

        return back()->with('success', 'Penilaian essay berhasil disimpan.');
    }

    /** Export hasil ke CSV */
    public function export(Exam $exam)
    {
        $this->authorizeExam($exam);

        $participants = $exam->participants()
            ->with(['violationLogs'])
            ->whereIn('status', ['completed', 'blocked'])
            ->orderByDesc('score')
            ->get();

        $filename = 'hasil-' . \Illuminate\Support\Str::slug($exam->title) . '-' . now()->format('Ymd-His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($participants, $exam) {
            $handle = fopen('php://output', 'w');

            // BOM untuk Excel UTF-8
            fputs($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'No', 'Nama', 'Email', 'Skor', 'Lulus/Tidak', 'Status',
                'Benar', 'Total Soal', 'Pelanggaran', 'Mulai', 'Selesai', 'Durasi (menit)',
            ]);

            foreach ($participants as $i => $p) {
                $duration = null;
                if ($p->started_at && $p->submitted_at) {
                    $duration = round($p->started_at->diffInSeconds($p->submitted_at) / 60, 1);
                }

                fputcsv($handle, [
                    $i + 1,
                    $p->name,
                    $p->email,
                    $p->score ?? '-',
                    $p->is_passed === true ? 'Lulus' : ($p->is_passed === false ? 'Tidak Lulus' : '-'),
                    $p->status === 'blocked' ? 'Terblokir' : 'Selesai',
                    $p->total_correct,
                    $p->total_questions,
                    $p->violation_score,
                    $p->started_at?->format('d/m/Y H:i') ?? '-',
                    $p->submitted_at?->format('d/m/Y H:i') ?? '-',
                    $duration ?? '-',
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ── Private helpers ───────────────────────────────────────────────────

    private function recalculateScore(Participant $participant): void
    {
        $answers      = $participant->answers()->with('question')->get();
        $totalPoints  = $answers->sum(fn($a) => $a->question->points);
        $earnedPoints = $answers->sum('points_earned');

        $score    = $totalPoints > 0 ? round(($earnedPoints / $totalPoints) * 100, 2) : 0;
        $isPassed = $score >= $participant->exam->passing_grade;

        $participant->update([
            'score'          => $score,
            'is_passed'      => $isPassed,
            'total_correct'  => $answers->where('is_correct', true)->count(),
            'total_questions'=> $answers->count(),
        ]);
    }

    private function scoreDistribution(Exam $exam): array
    {
        $buckets = [
            '0-9' => 0, '10-19' => 0, '20-29' => 0, '30-39' => 0,
            '40-49' => 0, '50-59' => 0, '60-69' => 0, '70-79' => 0,
            '80-89' => 0, '90-100' => 0,
        ];

        $exam->participants()->whereNotNull('score')->each(function ($p) use (&$buckets) {
            $bucket = min(floor($p->score / 10), 9);
            $labels = array_keys($buckets);
            $buckets[$labels[$bucket]]++;
        });

        return $buckets;
    }

    private function authorizeExam(Exam $exam): void
    {
        if ($exam->admin_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki akses ke ujian ini.');
        }
    }
}