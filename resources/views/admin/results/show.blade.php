@extends('layouts.app')

@section('title', 'Detail Hasil — ' . $participant->name)
@section('page-title', 'Detail Hasil Peserta')

@section('breadcrumb')
    <a href="{{ route('admin.results.index', $exam) }}" class="hover:text-slate-600">Hasil</a>
    <span class="mx-1">/</span>
    <span class="text-slate-600">{{ $participant->name }}</span>
@endsection

@section('content')
<div class="max-w-4xl space-y-6">

    {{-- Kartu peserta --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-6">
        <div class="flex items-start justify-between gap-4 flex-wrap">
            <div>
                <h2 class="text-xl font-bold text-slate-900">{{ $participant->name }}</h2>
                <p class="text-slate-500">{{ $participant->email }}</p>
            </div>
            <div class="text-center">
                <p class="text-4xl font-extrabold {{ $participant->is_passed ? 'text-emerald-600' : ($participant->is_passed === null ? 'text-amber-500' : 'text-red-600') }}">
                    {{ $participant->score !== null ? number_format($participant->score, 1) : '—' }}
                </p>
                <p class="text-xs text-slate-400 mt-0.5">Nilai / KKM {{ $exam->passing_grade }}</p>
                @if($participant->is_passed === true)
                    <span class="text-xs px-3 py-1 rounded-full bg-emerald-100 text-emerald-700 font-semibold">✓ Lulus</span>
                @elseif($participant->is_passed === false)
                    <span class="text-xs px-3 py-1 rounded-full bg-red-100 text-red-700 font-semibold">✗ Tidak Lulus</span>
                @else
                    <span class="text-xs px-3 py-1 rounded-full bg-amber-100 text-amber-700 font-semibold">⏳ Pending</span>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mt-5">
            @foreach([
                ['label' => 'Jawaban Benar', 'value' => $participant->total_correct ?? '—'],
                ['label' => 'Total Soal',    'value' => $participant->total_questions ?? '—'],
                ['label' => 'Pelanggaran',   'value' => $participant->violation_score, 'red' => true],
                ['label' => 'Mulai',         'value' => $participant->started_at?->format('H:i') ?? '—'],
                ['label' => 'Selesai',       'value' => $participant->submitted_at?->format('H:i') ?? '—'],
            ] as $s)
                <div class="bg-slate-50 rounded-xl p-3 text-center">
                    <p class="text-xl font-bold {{ isset($s['red']) && $s['red'] && $participant->violation_score > 0 ? 'text-red-600' : 'text-slate-900' }}">{{ $s['value'] }}</p>
                    <p class="text-xs text-slate-400 mt-0.5">{{ $s['label'] }}</p>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Detail jawaban --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="font-semibold text-slate-900">Detail Jawaban</h2>
        </div>

        @if($participant->answers->isEmpty())
            <p class="p-8 text-center text-sm text-slate-400">Tidak ada jawaban tercatat.</p>
        @else
            <form method="POST" action="{{ route('admin.results.score-essay', [$exam, $participant]) }}"
                  class="divide-y divide-slate-100" id="essay-score-form">
                @csrf
                @php $hasEssay = $participant->answers->where('question.type', 'essay')->isNotEmpty(); @endphp

                @foreach($participant->answers as $i => $answer)
                    @php $q = $answer->question; @endphp
                    <div class="p-5">
                        <input type="hidden" name="answers[{{ $i }}][id]" value="{{ $answer->id }}">

                        <div class="flex items-start gap-3">
                            <span class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-bold shrink-0
                                         {{ $answer->is_correct === true  ? 'bg-emerald-100 text-emerald-700' : '' }}
                                         {{ $answer->is_correct === false ? 'bg-red-100 text-red-600'         : '' }}
                                         {{ $answer->is_correct === null  ? 'bg-amber-100 text-amber-600'     : '' }}">
                                {{ $i + 1 }}
                            </span>
                            <div class="flex-1 min-w-0">
                                {{-- Badge tipe + poin --}}
                                <div class="flex items-center gap-2 mb-1.5">
                                    <span class="text-xs px-2 py-0.5 rounded-full
                                        {{ $q->type === 'multiple_choice' ? 'bg-blue-100 text-blue-700' : '' }}
                                        {{ $q->type === 'true_false'      ? 'bg-violet-100 text-violet-700' : '' }}
                                        {{ $q->type === 'essay'           ? 'bg-amber-100 text-amber-700' : '' }}">
                                        {{ match($q->type) { 'multiple_choice' => 'Pilihan Ganda', 'true_false' => 'Benar/Salah', 'essay' => 'Uraian' } }}
                                    </span>
                                    <span class="text-xs text-slate-400">{{ $q->points }} poin</span>
                                    @if($answer->is_correct === true)
                                        <span class="text-xs text-emerald-600 font-semibold">✓ Benar (+{{ $answer->points_earned }})</span>
                                    @elseif($answer->is_correct === false)
                                        <span class="text-xs text-red-600 font-semibold">✗ Salah (+{{ $answer->points_earned }})</span>
                                    @else
                                        <span class="text-xs text-amber-600">Belum dinilai</span>
                                    @endif
                                </div>

                                {{-- Teks soal --}}
                                <p class="text-sm text-slate-800 mb-2">{{ $q->question_text }}</p>

                                {{-- Jawaban peserta --}}
                                @if($answer->selectedOption)
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs text-slate-500">Jawaban:</span>
                                        <span class="text-sm font-medium px-2 py-0.5 rounded-lg
                                                     {{ $answer->is_correct ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-red-50 text-red-800 border border-red-200' }}">
                                            {{ $answer->selectedOption->option_text }}
                                        </span>
                                    </div>
                                    @if(!$answer->is_correct && $q->options->where('is_correct', true)->first())
                                        <p class="mt-1 text-xs text-emerald-600">
                                            Jawaban benar: {{ $q->options->where('is_correct', true)->first()->option_text }}
                                        </p>
                                    @endif

                                @elseif($answer->essay_answer)
                                    <div class="mt-2 bg-slate-50 rounded-xl p-3 border border-slate-200 text-sm text-slate-700">
                                        {{ $answer->essay_answer }}
                                    </div>

                                    {{-- Form penilaian essay --}}
                                    <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 mb-1">
                                                Poin Diberikan (0–{{ $q->points }})
                                            </label>
                                            <input type="number"
                                                   name="answers[{{ $i }}][points_earned]"
                                                   value="{{ old("answers.$i.points_earned", $answer->points_earned) }}"
                                                   min="0" max="{{ $q->points }}"
                                                   class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-slate-600 mb-1">Catatan Penilaian</label>
                                            <input type="text"
                                                   name="answers[{{ $i }}][essay_score_note]"
                                                   value="{{ old("answers.$i.essay_score_note", $answer->essay_score_note) }}"
                                                   placeholder="opsional"
                                                   class="w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                        </div>
                                    </div>

                                    @if($q->essay_answer_key)
                                        <details class="mt-2">
                                            <summary class="text-xs text-indigo-600 cursor-pointer hover:underline">Lihat kunci jawaban</summary>
                                            <p class="mt-1.5 text-xs text-slate-600 bg-indigo-50 p-3 rounded-lg">{{ $q->essay_answer_key }}</p>
                                        </details>
                                    @endif
                                @else
                                    <p class="text-xs text-slate-400 italic">Tidak menjawab</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach

                @if($hasEssay)
                    <div class="px-6 py-4 border-t border-slate-100">
                        <button type="submit"
                                class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold transition-colors shadow-sm">
                            Simpan Penilaian Essay
                        </button>
                    </div>
                @endif
            </form>
        @endif
    </div>
</div>
@endsection
