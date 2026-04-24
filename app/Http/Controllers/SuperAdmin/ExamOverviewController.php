<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Http\Request;

class ExamOverviewController extends Controller
{
    /**
     * Daftar semua ujian dari semua admin
     */
    public function index(Request $request)
    {
        $query = Exam::with(['admin', 'passcode'])
            ->withCount([
                'participants',
                'participants as ongoing_count'  => fn($q) => $q->where('status', 'ongoing'),
                'participants as blocked_count'  => fn($q) => $q->where('status', 'blocked'),
                'participants as finished_count' => fn($q) => $q->where('status', 'completed'),
                'questions',
                'passcodes',
            ]);

        // Filter pencarian judul
        if ($request->filled('search')) {
            $query->where('title', 'like', "%{$request->search}%");
        }

        // Filter by admin
        if ($request->filled('admin_id')) {
            $query->where('admin_id', $request->admin_id);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by tanggal
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $exams  = $query->latest()->paginate(15)->withQueryString();
        $admins = User::where('role', 'admin')->orderBy('name')->get();

        // Statistik global
        $stats = [
            'total'    => Exam::count(),
            'active'   => Exam::where('status', 'active')->count(),
            'draft'    => Exam::where('status', 'draft')->count(),
            'closed'   => Exam::where('status', 'closed')->count(),
            'ongoing_participants' => Participant::where('status', 'ongoing')->count(),
        ];

        return view('superadmin.exams.index', compact('exams', 'admins', 'stats'));
    }

    /**
     * Detail satu ujian (view-only untuk super admin)
     */
    public function show(Exam $exam)
    {
        $exam->load(['admin', 'questions.options']);

        $participantStats = [
            'total'     => $exam->participants()->count(),
            'ongoing'   => $exam->participants()->where('status', 'ongoing')->count(),
            'completed' => $exam->participants()->where('status', 'completed')->count(),
            'blocked'   => $exam->participants()->where('status', 'blocked')->count(),
            'waiting'   => $exam->participants()->where('status', 'waiting')->count(),
            'avg_score' => $exam->participants()
                ->whereNotNull('score')
                ->avg('score'),
            'avg_violation' => $exam->participants()->avg('violation_score'),
        ];

        $participants = $exam->participants()
            ->latest('started_at')
            ->paginate(20);

        return view('superadmin.exams.show', compact('exam', 'participantStats', 'participants'));
    }
}