<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    /**
     * Daftar semua audit log dengan filter
     */
    public function index(Request $request)
    {
        $query = AuditLog::with('user')->latest();

        // Filter by user/admin
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filter by aksi
        if ($request->filled('action')) {
            $query->where('action', 'like', "%{$request->action}%");
        }

        // Filter by target type
        if ($request->filled('target_type')) {
            $query->where('target_type', $request->target_type);
        }

        // Filter by rentang tanggal
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Filter by IP address
        if ($request->filled('ip_address')) {
            $query->where('ip_address', $request->ip_address);
        }

        $logs = $query->paginate(25)->withQueryString();

        // Data untuk dropdown filter
        $users       = User::whereIn('role', ['super_admin', 'admin'])->orderBy('name')->get();
        $actions     = AuditLog::select('action')->distinct()->orderBy('action')->pluck('action');
        $targetTypes = AuditLog::select('target_type')->whereNotNull('target_type')->distinct()->pluck('target_type');

        // Statistik ringkas
        $stats = [
            'total_today'  => AuditLog::whereDate('created_at', today())->count(),
            'total_week'   => AuditLog::where('created_at', '>=', now()->startOfWeek())->count(),
            'total_month'  => AuditLog::where('created_at', '>=', now()->startOfMonth())->count(),
            'unique_ips'   => AuditLog::whereDate('created_at', today())->distinct('ip_address')->count('ip_address'),
        ];

        return view('superadmin.audit-logs.index', compact(
            'logs', 'users', 'actions', 'targetTypes', 'stats'
        ));
    }

    /**
     * Detail satu audit log entry
     */
    public function show(AuditLog $auditLog)
    {
        $auditLog->load('user');
        return view('superadmin.audit-logs.show', compact('auditLog'));
    }

    /**
     * Export log ke CSV
     */
    public function export(Request $request)
    {
        $query = AuditLog::with('user')->latest();

        // Terapkan filter yang sama seperti index
        if ($request->filled('user_id'))    $query->where('user_id', $request->user_id);
        if ($request->filled('action'))     $query->where('action', 'like', "%{$request->action}%");
        if ($request->filled('date_from'))  $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->filled('date_to'))    $query->whereDate('created_at', '<=', $request->date_to);

        $logs = $query->get();

        $filename = 'audit-log-' . now()->format('Y-m-d-His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($logs) {
            $handle = fopen('php://output', 'w');

            // Header CSV
            fputcsv($handle, [
                'ID', 'Pengguna', 'Email', 'Aksi', 'Target', 'Target ID',
                'IP Address', 'Waktu',
            ]);

            foreach ($logs as $log) {
                fputcsv($handle, [
                    $log->id,
                    $log->user?->name ?? 'System',
                    $log->user?->email ?? '-',
                    $log->action,
                    $log->target_type ?? '-',
                    $log->target_id ?? '-',
                    $log->ip_address ?? '-',
                    $log->created_at->format('d/m/Y H:i:s'),
                ]);
            }

            fclose($handle);
        };

        AuditLog::record('export_audit_log');

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Hapus log lama (lebih dari X hari) — hanya super admin
     */
    public function purge(Request $request)
    {
        $validated = $request->validate([
            'older_than_days' => ['required', 'integer', 'min:30', 'max:365'],
        ], [
            'older_than_days.required' => 'Jumlah hari wajib diisi.',
            'older_than_days.min'      => 'Minimal 30 hari.',
            'older_than_days.max'      => 'Maksimal 365 hari.',
        ]);

        $cutoff  = now()->subDays($validated['older_than_days']);
        $deleted = AuditLog::where('created_at', '<', $cutoff)->count();

        AuditLog::where('created_at', '<', $cutoff)->delete();

        // Log aksi purge itu sendiri
        AuditLog::record('purge_audit_log', null, [], [
            'older_than_days' => $validated['older_than_days'],
            'deleted_count'   => $deleted,
        ]);

        return back()->with('success', "{$deleted} entri audit log yang lebih lama dari {$validated['older_than_days']} hari berhasil dihapus.");
    }

    /**
     * Helper: label aksi ramah pengguna
     */
    public static function actionLabel(string $action): string
    {
        $labels = [
            'login'                 => 'Login',
            'logout'                => 'Logout',
            'create_admin'          => 'Buat admin baru',
            'update_admin'          => 'Edit data admin',
            'delete_admin'          => 'Hapus admin',
            'activate_admin'        => 'Aktifkan admin',
            'deactivate_admin'      => 'Nonaktifkan admin',
            'reset_password_admin'  => 'Reset password admin',
            'update_setting'        => 'Ubah pengaturan global',
            'export_audit_log'      => 'Export audit log',
            'purge_audit_log'       => 'Hapus audit log lama',
        ];

        return $labels[$action] ?? ucwords(str_replace('_', ' ', $action));
    }
}