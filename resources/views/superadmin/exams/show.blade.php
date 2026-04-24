@extends('layouts.app')

@section('title', 'Detail Ujian — ' . $exam->title)
@section('page-title', Str::limit($exam->title, 50))

@section('breadcrumb')
    <a href="{{ route('superadmin.exams.index') }}" class="hover:text-slate-600">Semua Ujian</a>
    <span class="mx-1">/</span>
    <span class="text-slate-600">{{ Str::limit($exam->title, 30) }}</span>
@endsection

@section('content')
<div class="space-y-6 max-w-5xl">

    {{-- Meta ujian --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Info utama --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
            <div class="flex items-start justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">{{ $exam->title }}</h2>
                    @if($exam->description)
                        <p class="text-slate-500 text-sm mt-1">{{ $exam->description }}</p>
                    @endif
                </div>
                <span class="shrink-0 text-xs px-2.5 py-1 rounded-full font-medium
                    {{ $exam->status === 'active' ? 'bg-emerald-100 text-emerald-700' : '' }}
                    {{ $exam->status === 'draft'  ? 'bg-slate-100 text-slate-600'    : '' }}
                    {{ $exam->status === 'closed' ? 'bg-rose-100 text-rose-700'      : '' }}">
                    {{ match($exam->status) { 'active' => '● Aktif', 'draft' => 'Draft', 'closed' => 'Ditutup' } }}
                </span>
            </div>

            <div class="grid grid-cols-2 gap-2 text-sm">
                @foreach([
                    ['label' => 'Admin',           'value' => $exam->admin?->name ?? '—'],
                    ['label' => 'Institusi',        'value' => $exam->admin?->institution ?? '—'],
                    ['label' => 'Durasi',           'value' => $exam->duration_minutes . ' menit'],
                    ['label' => 'Nilai KKM',        'value' => $exam->passing_grade . '%'],
                    ['label' => 'Maks. Pelanggaran','value' => $exam->max_violation_score],
                    ['label' => 'Total Soal',       'value' => $exam->questions->count()],
                    ['label' => 'Acak Soal',        'value' => $exam->shuffle_questions ? 'Ya' : 'Tidak'],
                    ['label' => 'Acak Jawaban',     'value' => $exam->shuffle_choices   ? 'Ya' : 'Tidak'],
                    ['label' => 'Dibuat',           'value' => $exam->created_at->format('d M Y, H:i')],
                ] as $row)
                    <div class="flex justify-between py-1.5 border-b border-slate-50 last:border-0">
                        <span class="text-slate-500">{{ $row['label'] }}</span>
                        <span class="font-medium text-slate-900">{{ $row['value'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Statistik peserta --}}
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
            <h2 class="font-semibold text-slate-900 text-sm mb-4">Statistik Peserta</h2>
            <div class="space-y-3">
                @foreach([
                    ['label' => 'Total Peserta', 'value' => $participantStats['total'],     'color' => 'slate'],
                    ['label' => 'Menunggu',       'value' => $participantStats['waiting'],   'color' => 'blue'],
                    ['label' => 'Mengerjakan',    'value' => $participantStats['ongoing'],   'color' => 'emerald'],
                    ['label' => 'Selesai',        'value' => $participantStats['completed'], 'color' => 'violet'],
                    ['label' => 'Diblokir',       'value' => $participantStats['blocked'],   'color' => 'red'],
                ] as $s)
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-slate-500">{{ $s['label'] }}</span>
                        <span class="font-bold text-{{ $s['color'] }}-600">{{ $s['value'] }}</span>
                    </div>
                @endforeach

                <div class="pt-3 mt-3 border-t border-slate-100 space-y-2">
                    @if($participantStats['avg_score'] !== null)
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-500">Rata-rata Nilai</span>
                            <span class="font-bold text-slate-900">{{ number_format($participantStats['avg_score'], 1) }}</span>
                        </div>
                    @endif
                    @if($participantStats['avg_violation'] !== null)
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-500">Rata-rata Pelanggaran</span>
                            <span class="font-bold text-slate-900">{{ number_format($participantStats['avg_violation'], 1) }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Daftar peserta --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h2 class="font-semibold text-slate-900">Daftar Peserta</h2>
        </div>

        @if($participants->isEmpty())
            <p class="p-8 text-center text-sm text-slate-400">Belum ada peserta.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Peserta</th>
                            <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Status</th>
                            <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Nilai</th>
                            <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Pelanggaran</th>
                            <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Mulai</th>
                            <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Selesai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($participants as $p)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-900">{{ $p->name }}</p>
                                    <p class="text-xs text-slate-400">{{ $p->email }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="text-xs px-2 py-0.5 rounded-full
                                        {{ $p->status === 'ongoing'   ? 'bg-emerald-100 text-emerald-700' : '' }}
                                        {{ $p->status === 'completed' ? 'bg-violet-100 text-violet-700'   : '' }}
                                        {{ $p->status === 'blocked'   ? 'bg-red-100 text-red-700'         : '' }}
                                        {{ $p->status === 'waiting'   ? 'bg-blue-100 text-blue-700'       : '' }}">
                                        {{ match($p->status) {
                                            'ongoing'   => 'Mengerjakan',
                                            'completed' => 'Selesai',
                                            'blocked'   => 'Diblokir',
                                            'waiting'   => 'Menunggu',
                                            default     => $p->status,
                                        } }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 font-bold {{ $p->is_passed ? 'text-emerald-600' : ($p->score !== null ? 'text-red-600' : 'text-slate-400') }}">
                                    {{ $p->score !== null ? number_format($p->score, 1) : '—' }}
                                </td>
                                <td class="px-5 py-3 font-mono text-xs {{ $p->violation_score > 0 ? 'text-red-600' : 'text-slate-400' }}">
                                    {{ $p->violation_score }}
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-400">{{ $p->started_at?->format('d/m H:i') ?? '—' }}</td>
                                <td class="px-5 py-3 text-xs text-slate-400">{{ $p->submitted_at?->format('d/m H:i') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-4 border-t border-slate-100">{{ $participants->links() }}</div>
        @endif
    </div>
</div>
@endsection
