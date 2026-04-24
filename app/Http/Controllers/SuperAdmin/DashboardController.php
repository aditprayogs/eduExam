<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Exam;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_admins'       => User::where('role', 'admin')->count(),
            'active_admins'      => User::where('role', 'admin')->where('is_active', true)->count(),
            'total_exams'        => Exam::count(),
            'active_exams'       => Exam::where('status', 'active')->count(),
            'total_participants' => Participant::count(),
            'ongoing_exams'      => Participant::where('status', 'ongoing')->count(),
            'blocked_today'      => Participant::where('status', 'blocked')
                                        ->whereDate('updated_at', today())
                                        ->count(),
            'exams_today'        => Exam::whereDate('created_at', today())->count(),
        ];

        // Grafik ujian per bulan (6 bulan terakhir)
        $examsPerMonth = Exam::selectRaw('MONTH(created_at) as month, YEAR(created_at) as year, COUNT(*) as total')
            ->where('created_at', '>=', now()->subMonths(6))
            ->groupBy('year', 'month')
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        // Aktivitas audit terbaru
        $recentAuditLogs = AuditLog::with('user')
            ->latest()
            ->take(10)
            ->get();

        // Admin terbaru mendaftar
        $recentAdmins = User::where('role', 'admin')
            ->latest()
            ->take(5)
            ->get();

        // Ujian aktif saat ini
        $activeExams = Exam::with(['admin', 'participants' => function ($q) {
                $q->where('status', 'ongoing');
            }])
            ->where('status', 'active')
            ->latest()
            ->take(5)
            ->get();

        return view('superadmin.dashboard', compact(
            'stats',
            'examsPerMonth',
            'recentAuditLogs',
            'recentAdmins',
            'activeExams'
        ));
    }
}