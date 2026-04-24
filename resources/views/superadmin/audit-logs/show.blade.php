@extends('layouts.app')

@section('title', 'Detail Log #' . $auditLog->id)
@section('page-title', 'Detail Audit Log')

@section('breadcrumb')
    <a href="{{ route('superadmin.audit-logs.index') }}" class="hover:text-slate-600">Audit Log</a>
    <span class="mx-1">/</span>
    <span class="text-slate-600">#{{ $auditLog->id }}</span>
@endsection

@section('content')
<div class="max-w-2xl">
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">

        {{-- Header --}}
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center text-sm font-semibold px-3 py-1 rounded-full
                    {{ str_contains($auditLog->action, 'delete') || str_contains($auditLog->action, 'purge') ? 'bg-red-100 text-red-700'       : '' }}
                    {{ str_contains($auditLog->action, 'create') ? 'bg-emerald-100 text-emerald-700' : '' }}
                    {{ str_contains($auditLog->action, 'export') ? 'bg-blue-100 text-blue-700'       : '' }}
                    {{ !str_contains($auditLog->action, 'delete') && !str_contains($auditLog->action, 'create') && !str_contains($auditLog->action, 'export') ? 'bg-slate-100 text-slate-700' : '' }}">
                    {{ \App\Http\Controllers\SuperAdmin\AuditLogController::actionLabel($auditLog->action) }}
                </span>
            </div>
            <span class="text-xs text-slate-400">{{ $auditLog->created_at->format('d M Y, H:i:s') }}</span>
        </div>

        {{-- Detail --}}
        <div class="p-6 space-y-4">

            {{-- Pelaku --}}
            <div class="flex items-center gap-4 p-4 bg-slate-50 rounded-xl">
                <div class="w-10 h-10 rounded-full bg-indigo-500 flex items-center justify-center text-white font-bold text-sm shrink-0">
                    {{ $auditLog->user ? strtoupper(substr($auditLog->user->name, 0, 1)) : 'S' }}
                </div>
                <div>
                    <p class="font-semibold text-slate-900">{{ $auditLog->user?->name ?? 'System' }}</p>
                    <p class="text-xs text-slate-400">
                        {{ $auditLog->user?->email ?? '—' }} ·
                        {{ $auditLog->user?->role === 'super_admin' ? 'Super Admin' : 'Admin' }}
                    </p>
                </div>
            </div>

            {{-- Info dasar --}}
            <div class="space-y-2 text-sm">
                <div class="grid grid-cols-2 gap-2">
                    @foreach([
                        ['label' => 'ID Log',      'value' => '#' . $auditLog->id],
                        ['label' => 'Aksi (Raw)',   'value' => $auditLog->action],
                        ['label' => 'Target',       'value' => $auditLog->target_type ?? '—'],
                        ['label' => 'Target ID',    'value' => $auditLog->target_id   ?? '—'],
                        ['label' => 'IP Address',   'value' => $auditLog->ip_address  ?? '—'],
                        ['label' => 'User Agent',   'value' => Str::limit($auditLog->user_agent ?? '—', 60)],
                        ['label' => 'Waktu',        'value' => $auditLog->created_at->format('d M Y, H:i:s')],
                    ] as $row)
                        <div class="p-3 bg-slate-50 rounded-xl">
                            <p class="text-xs font-medium text-slate-400 mb-0.5">{{ $row['label'] }}</p>
                            <p class="font-semibold text-slate-900 text-xs break-all">{{ $row['value'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Old values --}}
            @if($auditLog->old_values && count($auditLog->old_values) > 0)
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Nilai Lama</p>
                    <div class="bg-red-50 border border-red-200 rounded-xl p-4">
                        <pre class="text-xs text-red-800 overflow-x-auto whitespace-pre-wrap">{{ json_encode($auditLog->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                </div>
            @endif

            {{-- New values --}}
            @if($auditLog->new_values && count($auditLog->new_values) > 0)
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Nilai Baru</p>
                    <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4">
                        <pre class="text-xs text-emerald-800 overflow-x-auto whitespace-pre-wrap">{{ json_encode($auditLog->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                </div>
            @endif

            @if((!$auditLog->old_values || count($auditLog->old_values) === 0) &&
                (!$auditLog->new_values || count($auditLog->new_values) === 0))
                <p class="text-xs text-slate-400 italic text-center py-4">Tidak ada perubahan data yang tercatat.</p>
            @endif
        </div>

        {{-- Footer --}}
        <div class="px-6 py-4 border-t border-slate-100 flex items-center justify-between">
            <a href="{{ route('superadmin.audit-logs.index', ['user_id' => $auditLog->user_id]) }}"
               class="text-xs text-indigo-600 hover:underline">
                ← Log lainnya dari pengguna ini
            </a>
            <a href="{{ route('superadmin.audit-logs.index') }}"
               class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-xs hover:bg-slate-50 transition-colors">
                Kembali ke Daftar Log
            </a>
        </div>
    </div>
</div>
@endsection
