@extends('layouts.app')

@section('title', 'Hasil — ' . $exam->title)
@section('page-title', 'Hasil Ujian')

@section('breadcrumb')
    <a href="{{ route('admin.exams.show', $exam) }}" class="hover:text-slate-600">{{ Str::limit($exam->title, 30) }}</a>
    <span class="mx-1">/</span>
    <span class="text-slate-600">Hasil</span>
@endsection

@section('topbar-actions')
    <a href="{{ route('admin.results.export', $exam) }}"
       class="flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm hover:bg-slate-50 transition-colors">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
        </svg>
        Export CSV
    </a>
@endsection

@section('content')

{{-- Stats --}}
<div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3 mb-6">
    @foreach([
        ['label' => 'Total Selesai', 'value' => $stats['total']],
        ['label' => 'Lulus', 'value' => $stats['passed'], 'color' => 'emerald'],
        ['label' => 'Tidak Lulus', 'value' => $stats['failed'], 'color' => 'red'],
        ['label' => 'Rata-rata', 'value' => $stats['avg_score']],
        ['label' => 'Tertinggi', 'value' => $stats['highest'] ?? '—'],
        ['label' => 'Terendah', 'value' => $stats['lowest'] ?? '—'],
        ['label' => 'Rata Pelanggaran', 'value' => $stats['avg_violation']],
    ] as $s)
        <div class="bg-white rounded-xl border border-slate-100 shadow-sm p-3 text-center">
            <p class="text-lg font-bold {{ isset($s['color']) && $s['color'] === 'emerald' ? 'text-emerald-600' : (isset($s['color']) && $s['color'] === 'red' ? 'text-red-600' : 'text-slate-900') }}">
                {{ $s['value'] }}
            </p>
            <p class="text-xs text-slate-400 mt-0.5">{{ $s['label'] }}</p>
        </div>
    @endforeach
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    {{-- Distribusi skor --}}
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
        <h2 class="font-semibold text-slate-900 mb-4 text-sm">Distribusi Nilai</h2>
        <canvas id="distributionChart" height="120"></canvas>
    </div>

    {{-- Ringkasan --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
        <h2 class="font-semibold text-slate-900 mb-4 text-sm">Ringkasan Kelulusan</h2>
        @php
            $passRate = $stats['total'] > 0 ? round(($stats['passed'] / $stats['total']) * 100) : 0;
        @endphp
        <div class="flex items-center justify-center mb-4">
            <div class="relative w-32 h-32">
                <canvas id="donutChart"></canvas>
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <span class="text-2xl font-bold text-slate-900">{{ $passRate }}%</span>
                    <span class="text-xs text-slate-400">lulus</span>
                </div>
            </div>
        </div>
        <div class="space-y-2 text-sm">
            <div class="flex items-center justify-between">
                <span class="flex items-center gap-2 text-slate-600"><span class="w-3 h-3 rounded-sm bg-emerald-500"></span> Lulus</span>
                <span class="font-semibold text-emerald-600">{{ $stats['passed'] }}</span>
            </div>
            <div class="flex items-center justify-between">
                <span class="flex items-center gap-2 text-slate-600"><span class="w-3 h-3 rounded-sm bg-red-400"></span> Tidak Lulus</span>
                <span class="font-semibold text-red-600">{{ $stats['failed'] }}</span>
            </div>
            <div class="flex items-center justify-between pt-2 border-t border-slate-100">
                <span class="text-slate-500">KKM</span>
                <span class="font-semibold">{{ $exam->passing_grade }}</span>
            </div>
        </div>
    </div>
</div>

{{-- Filter --}}
<form method="GET" class="flex flex-wrap gap-3 mb-4">
    <input type="text" name="search" value="{{ request('search') }}"
           placeholder="Cari nama / email..."
           class="flex-1 min-w-48 px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
    <select name="status"
            class="px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
        <option value="">Semua Status</option>
        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Selesai</option>
        <option value="blocked"   {{ request('status') === 'blocked'   ? 'selected' : '' }}>Terblokir</option>
    </select>
    <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-500 transition-colors">Cari</button>
</form>

{{-- Tabel ranking --}}
<div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 border-b border-slate-100">
                <tr>
                    <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider w-12">No</th>
                    <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Peserta</th>
                    <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Nilai</th>
                    <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                    <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Benar</th>
                    <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Pelanggaran</th>
                    <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Selesai</th>
                    <th class="px-5 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($results as $i => $p)
                    <tr class="hover:bg-slate-50 transition-colors">
                        <td class="px-5 py-3 text-slate-400 text-xs">{{ $results->firstItem() + $i }}</td>
                        <td class="px-5 py-3">
                            <p class="font-medium text-slate-900">{{ $p->name }}</p>
                            <p class="text-xs text-slate-400">{{ $p->email }}</p>
                        </td>
                        <td class="px-5 py-3">
                            <span class="font-bold text-lg {{ $p->is_passed ? 'text-emerald-600' : 'text-red-600' }}">
                                {{ $p->score !== null ? number_format($p->score, 1) : '—' }}
                            </span>
                        </td>
                        <td class="px-5 py-3">
                            @if($p->is_passed === null)
                                <span class="text-xs px-2 py-0.5 rounded-full bg-amber-100 text-amber-700">Pending</span>
                            @elseif($p->is_passed)
                                <span class="text-xs px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">✓ Lulus</span>
                            @else
                                <span class="text-xs px-2 py-0.5 rounded-full bg-red-100 text-red-700">✗ Tidak Lulus</span>
                            @endif
                            @if($p->status === 'blocked')
                                <span class="ml-1 text-xs px-2 py-0.5 rounded-full bg-rose-100 text-rose-700">Diblokir</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-slate-700">{{ $p->total_correct }}/{{ $p->total_questions }}</td>
                        <td class="px-5 py-3 font-mono text-xs {{ $p->violation_score > 0 ? 'text-red-600' : 'text-slate-400' }}">
                            {{ $p->violation_score }}
                        </td>
                        <td class="px-5 py-3 text-xs text-slate-400">
                            {{ $p->submitted_at?->format('d/m H:i') ?? '—' }}
                        </td>
                        <td class="px-5 py-3">
                            <a href="{{ route('admin.results.show', [$exam, $p]) }}"
                               class="text-xs px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition-colors">
                                Detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-5 py-8 text-center text-sm text-slate-400">
                            Belum ada hasil ujian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-5 py-4 border-t border-slate-100">{{ $results->links() }}</div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const dist = @json($distribution);

    // Bar chart distribusi
    new Chart(document.getElementById('distributionChart'), {
        type: 'bar',
        data: {
            labels: Object.keys(dist),
            datasets: [{
                label: 'Jumlah Peserta',
                data: Object.values(dist),
                backgroundColor: '#818cf8',
                borderRadius: 5,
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

    // Donut chart kelulusan
    new Chart(document.getElementById('donutChart'), {
        type: 'doughnut',
        data: {
            datasets: [{
                data: [{{ $stats['passed'] }}, {{ $stats['failed'] }}],
                backgroundColor: ['#10b981', '#f87171'],
                borderWidth: 0,
                cutout: '72%',
            }]
        },
        options: { plugins: { legend: { display: false }, tooltip: { enabled: false } }, animation: { animateRotate: true } }
    });
})();
</script>
@endpush
