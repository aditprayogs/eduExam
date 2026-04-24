@extends('layouts.app')

@section('title', 'Audit Log')
@section('page-title', 'Audit Log')

@section('topbar-actions')
    <a href="{{ route('superadmin.audit-logs.export', request()->query()) }}"
       class="flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm hover:bg-slate-50 transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
        </svg>
        Export CSV
    </a>
@endsection

@section('content')

{{-- Stats --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
    @foreach([
        ['label' => 'Hari Ini',   'value' => $stats['total_today']],
        ['label' => 'Minggu Ini', 'value' => $stats['total_week']],
        ['label' => 'Bulan Ini',  'value' => $stats['total_month']],
        ['label' => 'IP Unik (hari ini)', 'value' => $stats['unique_ips']],
    ] as $s)
        <div class="bg-white rounded-xl border border-slate-100 shadow-sm p-4 text-center">
            <p class="text-2xl font-bold text-slate-900">{{ number_format($s['value']) }}</p>
            <p class="text-xs text-slate-400 mt-0.5">{{ $s['label'] }}</p>
        </div>
    @endforeach
</div>

{{-- Filter --}}
<div class="bg-white rounded-xl border border-slate-100 shadow-sm p-4 mb-6">
    <form method="GET" class="flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-40">
            <label class="block text-xs font-medium text-slate-500 mb-1">Pengguna</label>
            <select name="user_id"
                    class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
                <option value="">Semua Pengguna</option>
                @foreach($users as $user)
                    <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                        {{ $user->name }} ({{ $user->role === 'super_admin' ? 'SA' : 'Admin' }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex-1 min-w-40">
            <label class="block text-xs font-medium text-slate-500 mb-1">Aksi</label>
            <select name="action"
                    class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
                <option value="">Semua Aksi</option>
                @foreach($actions as $act)
                    <option value="{{ $act }}" {{ request('action') === $act ? 'selected' : '' }}>
                        {{ \App\Http\Controllers\SuperAdmin\AuditLogController::actionLabel($act) }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex-1 min-w-40">
            <label class="block text-xs font-medium text-slate-500 mb-1">Tipe Target</label>
            <select name="target_type"
                    class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
                <option value="">Semua Target</option>
                @foreach($targetTypes as $type)
                    <option value="{{ $type }}" {{ request('target_type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Dari</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}"
                   class="px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-500 mb-1">Sampai</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}"
                   class="px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div class="flex gap-2">
            <button type="submit"
                    class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-medium transition-colors">
                Filter
            </button>
            @if(request()->hasAny(['user_id','action','target_type','date_from','date_to','ip_address']))
                <a href="{{ route('superadmin.audit-logs.index') }}"
                   class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 text-sm hover:bg-slate-50 transition-colors">
                    Reset
                </a>
            @endif
        </div>
    </form>
</div>

{{-- Tabel log --}}
<div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
    @if($logs->isEmpty())
        <div class="p-12 text-center text-sm text-slate-400">Tidak ada log ditemukan.</div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-100">
                    <tr>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Waktu</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Pengguna</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Target</th>
                        <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">IP Address</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($logs as $log)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-5 py-3 text-xs text-slate-500 whitespace-nowrap">
                                <p>{{ $log->created_at->format('d M Y') }}</p>
                                <p class="font-mono">{{ $log->created_at->format('H:i:s') }}</p>
                            </td>
                            <td class="px-5 py-3">
                                <p class="font-medium text-slate-900 text-sm">{{ $log->user?->name ?? 'System' }}</p>
                                <p class="text-xs text-slate-400">
                                    {{ $log->user?->role === 'super_admin' ? 'Super Admin' : ($log->user ? 'Admin' : '—') }}
                                </p>
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex items-center text-xs font-medium px-2 py-0.5 rounded-full
                                    {{ str_contains($log->action, 'delete') || str_contains($log->action, 'purge') ? 'bg-red-100 text-red-700'     : '' }}
                                    {{ str_contains($log->action, 'create') || str_contains($log->action, 'activate') ? 'bg-emerald-100 text-emerald-700' : '' }}
                                    {{ str_contains($log->action, 'export') ? 'bg-blue-100 text-blue-700'   : '' }}
                                    {{ !str_contains($log->action, 'delete') && !str_contains($log->action, 'create') && !str_contains($log->action, 'activate') && !str_contains($log->action, 'export') ? 'bg-slate-100 text-slate-600' : '' }}">
                                    {{ \App\Http\Controllers\SuperAdmin\AuditLogController::actionLabel($log->action) }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-500">
                                @if($log->target_type)
                                    <span>{{ $log->target_type }}</span>
                                    @if($log->target_id)
                                        <span class="text-slate-400"> #{{ $log->target_id }}</span>
                                    @endif
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <a href="{{ route('superadmin.audit-logs.index', ['ip_address' => $log->ip_address]) }}"
                                   class="text-xs font-mono text-indigo-600 hover:underline">
                                    {{ $log->ip_address ?? '—' }}
                                </a>
                            </td>
                            <td class="px-5 py-3">
                                <a href="{{ route('superadmin.audit-logs.show', $log) }}"
                                   class="text-xs px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200 transition-colors">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-5 py-4 border-t border-slate-100">{{ $logs->links() }}</div>
    @endif
</div>

{{-- Purge old logs --}}
<div class="mt-6 bg-white rounded-2xl border border-red-200 shadow-sm p-5" x-data="{ open: false }">
    <div class="flex items-center justify-between">
        <div>
            <h3 class="font-semibold text-slate-900 text-sm">Bersihkan Log Lama</h3>
            <p class="text-xs text-slate-400 mt-0.5">Hapus log yang lebih lama dari X hari untuk menghemat ruang penyimpanan.</p>
        </div>
        <button @click="open = !open"
                class="px-4 py-2 rounded-xl border border-red-200 text-red-600 text-sm font-medium hover:bg-red-50 transition-colors">
            Bersihkan
        </button>
    </div>

    <div x-show="open" x-cloak x-transition class="mt-4 pt-4 border-t border-red-100">
        <form method="POST" action="{{ route('superadmin.audit-logs.purge') }}"
              onsubmit="return confirm('Yakin hapus log lama? Tindakan ini tidak dapat dibatalkan.')">
            @csrf
            <div class="flex items-end gap-3">
                <div class="flex-1">
                    <label class="block text-xs font-medium text-slate-600 mb-1">
                        Hapus log lebih lama dari (hari)
                    </label>
                    <input type="number" name="older_than_days" value="90" min="30" max="365"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-red-500">
                </div>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl bg-red-600 hover:bg-red-500 text-white text-sm font-semibold transition-colors">
                    Hapus Log
                </button>
            </div>
        </form>
    </div>
</div>

@endsection
