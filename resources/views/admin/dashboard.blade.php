@extends('layouts.app')

@section('title', 'Dashboard Admin')
@section('page-title', 'Dashboard')

@section('topbar-actions')
    <a href="{{ route('admin.exams.create') }}"
       class="flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold transition-colors shadow-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Buat Ujian
    </a>
@endsection

@section('content')

{{-- ── Stat Cards ─────────────────────────────────────────── --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    @php
        $cards = [
            ['label' => 'Total Ujian',       'value' => $stats['total_exams'],        'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2', 'color' => 'indigo'],
            ['label' => 'Ujian Aktif',        'value' => $stats['active_exams'],       'icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',                                                                                    'color' => 'emerald'],
            ['label' => 'Sedang Mengerjakan', 'value' => $stats['ongoing_now'],        'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',                                                                                    'color' => 'amber'],
            ['label' => 'Total Peserta',      'value' => $stats['total_participants'], 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0',    'color' => 'violet'],
        ];
    @endphp

    @foreach($cards as $card)
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 flex items-start gap-4">
            <div class="w-10 h-10 rounded-xl bg-{{ $card['color'] }}-100 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5 text-{{ $card['color'] }}-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $card['icon'] }}"/>
                </svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-slate-900">{{ number_format($card['value']) }}</p>
                <p class="text-xs text-slate-500 mt-0.5">{{ $card['label'] }}</p>
            </div>
        </div>
    @endforeach
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">

    {{-- ── Ujian Aktif ───────────────────────────────────────── --}}
    <div class="xl:col-span-2 space-y-4">
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
                <h2 class="font-semibold text-slate-900">Ujian Aktif Sekarang</h2>
                <a href="{{ route('admin.exams.index') }}" class="text-xs text-indigo-600 hover:underline">Lihat semua →</a>
            </div>

            @if($activeExams->isEmpty())
                <div class="p-8 text-center">
                    <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/>
                        </svg>
                    </div>
                    <p class="text-sm text-slate-400">Tidak ada ujian aktif saat ini</p>
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($activeExams as $exam)
                        <div class="px-6 py-4 hover:bg-slate-50 transition-colors">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex-1 min-w-0">
                                    <p class="font-semibold text-slate-900 truncate">{{ $exam->title }}</p>
                                    <div class="flex items-center gap-3 mt-1.5">
                                        <span class="inline-flex items-center gap-1 text-xs text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-full">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                            {{ $exam->ongoing_count }} sedang mengerjakan
                                        </span>
                                        <span class="text-xs text-slate-400">{{ $exam->completed_count }} selesai</span>
                                        @if($exam->blocked_count > 0)
                                            <span class="text-xs text-red-600">{{ $exam->blocked_count }} diblokir</span>
                                        @endif
                                    </div>
                                </div>
                                <a href="{{ route('admin.monitor.index', $exam) }}"
                                   class="shrink-0 px-3 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-medium transition-colors">
                                    Monitor
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- ── Chart Hasil Ujian ──────────────────────────────── --}}
        @if($examResultChart->isNotEmpty())
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
                <h2 class="font-semibold text-slate-900 mb-4">Hasil 6 Ujian Terakhir</h2>
                <canvas id="examResultChart" height="160"></canvas>
            </div>
        @endif
    </div>

    {{-- ── Sidebar kanan ─────────────────────────────────────── --}}
    <div class="space-y-4">

        {{-- Peserta Terblokir --}}
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
                <h2 class="font-semibold text-slate-900 text-sm">Terblokir Baru-baru Ini</h2>
                @if($stats['blocked_total'] > 0)
                    <span class="w-5 h-5 rounded-full bg-red-500 flex items-center justify-center text-white text-xs font-bold">
                        {{ min($stats['blocked_total'], 9) }}
                    </span>
                @endif
            </div>

            @if($blockedParticipants->isEmpty())
                <p class="p-5 text-xs text-slate-400 text-center">Tidak ada peserta terblokir</p>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($blockedParticipants as $bp)
                        <div class="px-5 py-3">
                            <p class="text-sm font-medium text-slate-900 truncate">{{ $bp->name }}</p>
                            <p class="text-xs text-slate-400 truncate">{{ $bp->exam->title }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Pelanggaran Terbaru --}}
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h2 class="font-semibold text-slate-900 text-sm">Pelanggaran Terbaru</h2>
            </div>

            @if($recentViolations->isEmpty())
                <p class="p-5 text-xs text-slate-400 text-center">Belum ada pelanggaran</p>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($recentViolations as $v)
                        <div class="px-5 py-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-medium text-slate-900 truncate">{{ $v->participant->name }}</p>
                                    <p class="text-xs text-red-600">{{ $v->label }}</p>
                                </div>
                                <span class="text-xs text-slate-400 shrink-0">{{ $v->occurred_at->diffForHumans() }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@if($examResultChart->isNotEmpty())
@push('scripts')
<script>
(function () {
    const data = @json($examResultChart);
    const ctx  = document.getElementById('examResultChart').getContext('2d');

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.map(e => e.title.length > 20 ? e.title.substring(0, 20) + '…' : e.title),
            datasets: [
                {
                    label: 'Lulus',
                    data: data.map(e => e.passed_count),
                    backgroundColor: '#10b981',
                    borderRadius: 4,
                },
                {
                    label: 'Tidak Lulus',
                    data: data.map(e => e.failed_count),
                    backgroundColor: '#f87171',
                    borderRadius: 4,
                },
            ]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11 } } },
                tooltip: {
                    callbacks: {
                        afterBody: (items) => {
                            const examData = data[items[0].dataIndex];
                            return examData.avg_score
                                ? [`Rata-rata: ${parseFloat(examData.avg_score).toFixed(1)}`]
                                : [];
                        }
                    }
                }
            },
            scales: {
                x: { stacked: false, grid: { display: false }, ticks: { font: { size: 11 } } },
                y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { stepSize: 1, font: { size: 11 } } }
            }
        }
    });
})();
</script>
@endpush
@endif
