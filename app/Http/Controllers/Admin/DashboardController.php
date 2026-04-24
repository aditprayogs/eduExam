<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Participant;
use App\Models\ViolationLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $adminId = Auth::id();

        // ── Statistik ringkas ujian milik admin ini ────────────────────────
        $stats = [
            'total_exams'    => Exam::where('admin_id', $adminId)->count(),
            'draft_exams'    => Exam::where('admin_id', $adminId)->where('status', 'draft')->count(),
            'active_exams'   => Exam::where('admin_id', $adminId)->where('status', 'active')->count(),
            'closed_exams'   => Exam::where('admin_id', $adminId)->where('status', 'closed')->count(),

            'total_participants' => Participant::whereHas('exam', fn($q) => $q->where('admin_id', $adminId))->count(),
            'ongoing_now'        => Participant::whereHas('exam', fn($q) => $q->where('admin_id', $adminId))
                                        ->where('status', 'ongoing')
                                        ->count(),
            'completed_today'    => Participant::whereHas('exam', fn($q) => $q->where('admin_id', $adminId))
                                        ->where('status', 'completed')
                                        ->whereDate('submitted_at', today())
                                        ->count(),
            'blocked_total'      => Participant::whereHas('exam', fn($q) => $q->where('admin_id', $adminId))
                                        ->where('status', 'blocked')
                                        ->count(),
        ];

        // ── Ujian aktif saat ini (dengan jumlah peserta sedang mengerjakan) ──
        $activeExams = Exam::where('admin_id', $adminId)
            ->where('status', 'active')
            ->withCount([
                'participants',
                'participants as ongoing_count'   => fn($q) => $q->where('status', 'ongoing'),
                'participants as completed_count' => fn($q) => $q->where('status', 'completed'),
                'participants as blocked_count'   => fn($q) => $q->where('status', 'blocked'),
            ])
            ->latest()
            ->get();

        // ── 5 ujian terbaru (draft/closed) ───────────────────────────────
        $recentExams = Exam::where('admin_id', $adminId)
            ->where('status', '!=', 'active')
            ->withCount(['participants', 'questions', 'passcodes'])
            ->latest()
            ->take(5)
            ->get();

        // ── Grafik peserta per ujian (ujian 6 terbaru yang sudah closed) ─
        $examResultChart = Exam::where('admin_id', $adminId)
            ->where('status', 'closed')
            ->withCount([
                'participants as passed_count'    => fn($q) => $q->where('is_passed', true)->whereNotNull('score'),
                'participants as failed_count'    => fn($q) => $q->where('is_passed', false)->whereNotNull('score'),
                'participants as total_submitted' => fn($q) => $q->whereNotNull('score'),
            ])
            ->withAvg(['participants as avg_score' => fn($q) => $q->whereNotNull('score')], 'score')
            ->latest()
            ->take(6)
            ->get()
            ->reverse()
            ->values();

        // ── Pelanggaran terbaru di semua ujian milik admin ini ───────────
        $recentViolations = ViolationLog::whereHas(
                'participant.exam',
                fn($q) => $q->where('admin_id', $adminId)
            )
            ->with(['participant:id,name,exam_id', 'participant.exam:id,title'])
            ->latest('occurred_at')
            ->take(8)
            ->get();

        // ── Peserta yang sedang terblokir ────────────────────────────────
        $blockedParticipants = Participant::whereHas('exam', fn($q) => $q->where('admin_id', $adminId))
            ->where('is_blocked', true)
            ->with('exam:id,title')
            ->latest('updated_at')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'stats',
            'activeExams',
            'recentExams',
            'examResultChart',
            'recentViolations',
            'blockedParticipants',
        ));
    }
}
