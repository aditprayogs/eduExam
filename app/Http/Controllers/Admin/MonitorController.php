<?php

namespace App\Http\Controllers\Admin;

use App\Events\ParticipantStatusUpdated;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Participant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MonitorController extends Controller
{
    /** Halaman monitoring */
    public function index(Exam $exam)
    {
        $this->authorizeExam($exam);
        return view('admin.monitor.index', compact('exam'));
    }

    /** Endpoint JSON untuk polling data peserta (dipanggil setiap 5 detik) */
    public function data(Exam $exam)
    {
        $this->authorizeExam($exam);

        $participants = $exam->participants()
            ->with(['violationLogs' => fn($q) => $q->latest()->take(3)])
            ->get()
            ->map(function (Participant $p) use ($exam) {
                $remaining = null;
                if ($p->status === 'ongoing' && $p->started_at) {
                    $elapsed   = now()->diffInSeconds($p->started_at);
                    $total     = $exam->duration_minutes * 60;
                    $remaining = max(0, $total - $elapsed);
                }

                return [
                    'id'               => $p->id,
                    'name'             => $p->name,
                    'email'            => $p->email,
                    'status'           => $p->status,
                    'status_label'     => $this->statusLabel($p->status),
                    'violation_score'  => $p->violation_score,
                    'max_violation'    => $exam->max_violation_score,
                    'is_blocked'       => $p->is_blocked,
                    'block_reason'     => $p->block_reason,
                    'started_at'       => $p->started_at?->format('H:i:s'),
                    'submitted_at'     => $p->submitted_at?->format('H:i:s'),
                    'remaining_seconds'=> $remaining,
                    'last_question'    => $p->last_question_index,
                    'total_questions'  => count($p->question_order ?? []),
                    'score'            => $p->score,
                    'recent_violations'=> $p->violationLogs->map(fn($v) => [
                        'type'       => $v->label,
                        'score'      => $v->score_added,
                        'time'       => $v->occurred_at->format('H:i:s'),
                    ]),
                ];
            });

        $summary = [
            'waiting'   => $participants->where('status', 'waiting')->count(),
            'ongoing'   => $participants->where('status', 'ongoing')->count(),
            'completed' => $participants->where('status', 'completed')->count(),
            'blocked'   => $participants->where('status', 'blocked')->count(),
            'total'     => $participants->count(),
        ];

        return response()->json([
            'participants' => $participants,
            'summary'      => $summary,
            'updated_at'   => now()->format('H:i:s'),
        ]);
    }

    /** Detail pelanggaran satu peserta */
    public function detail(Exam $exam, Participant $participant)
    {
        $this->authorizeExam($exam);

        if ($participant->exam_id !== $exam->id) {
            abort(404);
        }

        $participant->load([
            'violationLogs',
            'answers.question',
            'answers.selectedOption',
        ]);

        return view('admin.monitor.detail', compact('exam', 'participant'));
    }

    /** Buka blokir peserta — peserta bisa lanjut dari soal terakhir */
    public function unblock(Request $request, Exam $exam, Participant $participant)
    {
        $this->authorizeExam($exam);

        if ($participant->exam_id !== $exam->id) {
            abort(404);
        }

        if (!$participant->is_blocked) {
            return response()->json(['success' => false, 'message' => 'Peserta tidak dalam status terblokir.'], 422);
        }

        // Unblock: set kembali ke ongoing, progres (soal, jawaban) tetap ada
        $participant->unblock();

        $nextQuestion = $participant->last_question_index + 1;
        $message = "Peserta {$participant->name} berhasil dibuka blokirnya. Peserta dapat melanjutkan dari soal #{$nextQuestion}.";

        if ($request->wantsJson()) {
            return response()->json([
                'success'            => true,
                'message'            => $message,
                'last_question_index'=> $participant->last_question_index,
            ]);
        }

        return back()->with('success', $message);
    }

    private function statusLabel(string $status): string
    {
        return match($status) {
            'waiting'   => 'Menunggu',
            'ongoing'   => 'Sedang mengerjakan',
            'completed' => 'Selesai',
            'blocked'   => 'Terblokir',
            default     => $status,
        };
    }

    private function authorizeExam(Exam $exam): void
    {
        if ($exam->admin_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki akses ke ujian ini.');
        }
    }
}