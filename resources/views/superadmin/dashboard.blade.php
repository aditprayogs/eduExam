@extends('layouts.app')

@section('title', 'Dashboard Super Admin')
@section('page-title', 'Dashboard')

@section('content')

{{-- Stat Cards --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    @php
        $cards = [
            ['label' => 'Total Admin',       'value' => $stats['total_admins'],       'sub' => $stats['active_admins'] . ' aktif',        'color' => 'indigo'],
            ['label' => 'Total Ujian',        'value' => $stats['total_exams'],        'sub' => $stats['active_exams'] . ' aktif',         'color' => 'violet'],
            ['label' => 'Total Peserta',      'value' => $stats['total_participants'], 'sub' => $stats['ongoing_exams'] . ' sedang ujian', 'color' => 'emerald'],
            ['label' => 'Diblokir Hari Ini',  'value' => $stats['blocked_today'],      'sub' => 'peserta diblokir',                        'color' => 'rose'],
        ];
    @endphp

    @foreach($cards as $card)
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
            <p class="text-3xl font-extrabold text-{{ $card['color'] }}-600">{{ number_format($card['value']) }}</p>
            <p class="text-sm font-medium text-slate-700 mt-1">{{ $card['label'] }}</p>
            <p class="text-xs text-slate-400 mt-0.5">{{ $card['sub'] }}</p>
        </div>
    @endforeach
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

    {{-- Chart --}}
    <div class="xl:col-span-2 space-y-6">
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
            <h2 class="font-semibold text-slate-900 mb-4">Ujian Dibuat — 6 Bulan Terakhir</h2>
            <canvas id="examsMonthChart" height="140"></canvas>
        </div>

        {{-- Ujian Aktif --}}
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                <h2 class="font-semibold text-slate-900">Ujian Aktif</h2>
                <a href="{{ route('superadmin.exams.index') }}?status=active" class="text-xs text-indigo-600 hover:underline">Semua →</a>
            </div>
            @if($activeExams->isEmpty())
                <p class="p-8 text-center text-sm text-slate-400">Tidak ada ujian aktif.</p>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($activeExams as $exam)
                        <div class="px-6 py-4 flex items-center justify-between gap-3 hover:bg-slate-50 transition-colors">
                            <div class="flex-1 min-w-0">
                                <p class="font-medium text-slate-900 truncate">{{ $exam->title }}</p>
                                <p class="text-xs text-slate-400 truncate">Admin: {{ $exam->admin?->name }}</p>
                            </div>
                            <div class="flex items-center gap-3 shrink-0">
                                <span class="text-xs text-emerald-600 font-semibold flex items-center gap-1">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                    {{ $exam->participants->count() }} mengerjakan
                                </span>
                                <a href="{{ route('superadmin.exams.show', $exam) }}"
                                   class="text-xs px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition-colors">
                                    Lihat
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Sidebar kanan --}}
    <div class="space-y-4">

        {{-- Admin Terbaru --}}
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
                <h2 class="font-semibold text-slate-900 text-sm">Admin Terbaru</h2>
                <a href="{{ route('superadmin.admins.index') }}" class="text-xs text-indigo-600 hover:underline">Semua →</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($recentAdmins as $admin)
                    <div class="flex items-center gap-3 px-5 py-3">
                        <div class="w-8 h-8 rounded-full bg-indigo-500 flex items-center justify-center text-white text-xs font-bold shrink-0">
                            {{ strtoupper(substr($admin->name, 0, 1)) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-slate-900 truncate">{{ $admin->name }}</p>
                            <p class="text-xs text-slate-400 truncate">{{ $admin->email }}</p>
                        </div>
                        <span class="shrink-0 w-2 h-2 rounded-full {{ $admin->is_active ? 'bg-emerald-400' : 'bg-slate-300' }}"></span>
                    </div>
                @empty
                    <p class="p-5 text-xs text-slate-400 text-center">Belum ada admin.</p>
                @endforelse
            </div>
        </div>

        {{-- Aktivitas Terbaru --}}
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
                <h2 class="font-semibold text-slate-900 text-sm">Aktivitas Terbaru</h2>
                <a href="{{ route('superadmin.audit-logs.index') }}" class="text-xs text-indigo-600 hover:underline">Semua →</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($recentAuditLogs as $log)
                    <div class="px-5 py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-medium text-slate-900 truncate">{{ $log->user?->name ?? 'System' }}</p>
                                <p class="text-xs text-slate-500">
                                    {{ \App\Http\Controllers\SuperAdmin\AuditLogController::actionLabel($log->action) }}
                                </p>
                            </div>
                            <p class="text-xs text-slate-400 shrink-0">{{ $log->created_at->diffForHumans(null, true) }}</p>
                        </div>
                    </div>
                @empty
                    <p class="p-5 text-xs text-slate-400 text-center">Belum ada log.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
(function () {
    const data = @json($examsPerMonth);

    const monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    const labels = data.map(d => `${monthNames[d.month - 1]} ${d.year}`);
    const totals = data.map(d => d.total);

    new Chart(document.getElementById('examsMonthChart'), {
        type: 'line',
        data: {
            labels,
            datasets: [{
                label: 'Ujian',
                data: totals,
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99,102,241,0.08)',
                borderWidth: 2.5,
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#6366f1',
                pointRadius: 4,
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1, font: { size: 11 } }, grid: { color: '#f1f5f9' } },
                x: { grid: { display: false }, ticks: { font: { size: 11 } } }
            }
        }
    });
})();
</script>
@endpush
