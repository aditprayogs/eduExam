@extends('layouts.app')

@section('title', 'Detail Peserta — ' . $participant->name)
@section('page-title', 'Detail Peserta')

@section('breadcrumb')
    <a href="{{ route('admin.monitor.index', $exam) }}" class="hover:text-slate-600">Monitor</a>
    <span class="mx-1">/</span>
    <span class="text-slate-600">{{ $participant->name }}</span>
@endsection

@section('content')
<div class="max-w-4xl space-y-6">

    {{-- Info peserta --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">{{ $participant->name }}</h2>
                <p class="text-slate-500 text-sm">{{ $participant->email }}</p>
            </div>
            <span class="px-3 py-1 rounded-full text-sm font-semibold
                         {{ $participant->is_blocked ? 'bg-red-100 text-red-700' : '' }}
                         {{ $participant->status === 'ongoing'   ? 'bg-emerald-100 text-emerald-700' : '' }}
                         {{ $participant->status === 'completed' ? 'bg-violet-100 text-violet-700'   : '' }}
                         {{ $participant->status === 'waiting'   ? 'bg-blue-100 text-blue-700'       : '' }}">
                {{ match($participant->status) {
                    'ongoing'   => 'Sedang Mengerjakan',
                    'completed' => 'Selesai',
                    'blocked'   => 'Terblokir',
                    'waiting'   => 'Menunggu',
                    default     => $participant->status,
                } }}
            </span>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-5">
            <div class="bg-slate-50 rounded-xl p-3 text-center">
                <p class="text-xl font-bold text-slate-900">{{ $participant->violation_score }}</p>
                <p class="text-xs text-slate-400 mt-0.5">Skor Pelanggaran</p>
                <p class="text-xs text-slate-400">/ {{ $exam->max_violation_score }}</p>
            </div>
            <div class="bg-slate-50 rounded-xl p-3 text-center">
                <p class="text-xl font-bold text-slate-900">{{ $participant->last_question_index + 1 ?? '—' }}</p>
                <p class="text-xs text-slate-400 mt-0.5">Soal Terakhir</p>
                <p class="text-xs text-slate-400">/ {{ count($participant->question_order ?? []) }}</p>
            </div>
            @if($participant->started_at)
                <div class="bg-slate-50 rounded-xl p-3 text-center">
                    <p class="text-sm font-bold text-slate-900">{{ $participant->started_at->format('H:i') }}</p>
                    <p class="text-xs text-slate-400 mt-0.5">Mulai</p>
                </div>
            @endif
            @if($participant->score !== null)
                <div class="bg-slate-50 rounded-xl p-3 text-center">
                    <p class="text-xl font-bold {{ $participant->is_passed ? 'text-emerald-600' : 'text-red-600' }}">
                        {{ number_format($participant->score, 1) }}
                    </p>
                    <p class="text-xs text-slate-400 mt-0.5">Nilai</p>
                </div>
            @endif
        </div>

        @if($participant->block_reason)
            <div class="mt-4 p-3 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">
                <span class="font-semibold">Alasan Blokir:</span> {{ $participant->block_reason }}
            </div>
        @endif
    </div>

    {{-- Riwayat Pelanggaran --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h2 class="font-semibold text-slate-900">Riwayat Pelanggaran ({{ $participant->violationLogs->count() }})</h2>
        </div>

        @if($participant->violationLogs->isEmpty())
            <p class="p-6 text-center text-sm text-slate-400">Tidak ada pelanggaran tercatat.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Waktu</th>
                            <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Jenis</th>
                            <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Poin Ditambahkan</th>
                            <th class="text-left px-5 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wider">Total Setelah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($participant->violationLogs as $log)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 text-slate-500 text-xs">{{ $log->occurred_at->format('H:i:s') }}</td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium px-2 py-0.5 rounded-full bg-red-100 text-red-700">
                                        ⚠️ {{ $log->label }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 font-mono font-bold text-red-600">+{{ $log->score_added }}</td>
                                <td class="px-5 py-3 font-mono text-slate-700">{{ $log->total_score_after }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Jawaban --}}
    @if($participant->answers->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="font-semibold text-slate-900">Jawaban ({{ $participant->answers->count() }})</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @foreach($participant->answers as $i => $answer)
                    <div class="px-6 py-4">
                        <div class="flex items-start gap-3">
                            <span class="w-7 h-7 rounded-full bg-slate-100 flex items-center justify-center text-xs font-bold text-slate-500 shrink-0">{{ $i + 1 }}</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm text-slate-700 mb-1 line-clamp-2">{{ $answer->question->question_text }}</p>
                                @if($answer->selectedOption)
                                    <p class="text-xs">
                                        <span class="text-slate-400">Jawaban: </span>
                                        <span class="font-medium text-slate-800">{{ $answer->selectedOption->option_text }}</span>
                                        @if($answer->is_correct)
                                            <span class="ml-1 text-emerald-600">✓ Benar</span>
                                        @elseif($answer->is_correct === false)
                                            <span class="ml-1 text-red-600">✗ Salah</span>
                                        @endif
                                    </p>
                                @elseif($answer->essay_answer)
                                    <p class="text-xs text-slate-600 mt-1 bg-slate-50 rounded-lg p-2">{{ Str::limit($answer->essay_answer, 200) }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>
@endsection
