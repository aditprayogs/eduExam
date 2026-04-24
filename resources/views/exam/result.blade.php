@extends('layouts.exam')

@section('title', 'Hasil Ujian — EduExam')
@section('exam-name', 'Hasil Ujian')

@section('content')
<div class="min-h-screen bg-gradient-to-br from-slate-50 to-indigo-50 flex items-center justify-center p-4 py-10">

    <div class="w-full max-w-xl space-y-6">

        {{-- Kartu Hasil Utama --}}
        <div class="bg-white rounded-2xl shadow-xl border border-slate-100 overflow-hidden">

            {{-- Banner status lulus/tidak --}}
            @php
                $isPassed  = $participant->is_passed;
                $isPending = $isPassed === null;
                $isBlocked = $participant->status === 'blocked';
            @endphp

            <div class="
                {{ $isBlocked ? 'bg-gradient-to-r from-red-600 to-rose-600' : '' }}
                {{ $isPending ? 'bg-gradient-to-r from-amber-500 to-orange-500' : '' }}
                {{ !$isPending && !$isBlocked && $isPassed  ? 'bg-gradient-to-r from-emerald-500 to-teal-600' : '' }}
                {{ !$isPending && !$isBlocked && !$isPassed ? 'bg-gradient-to-r from-red-500 to-rose-600' : '' }}
                px-8 py-6 text-center">

                <div class="text-4xl mb-2">
                    @if($isBlocked) 🚫
                    @elseif($isPending) ⏳
                    @elseif($isPassed) 🎉
                    @else ❌
                    @endif
                </div>

                <h1 class="text-2xl font-bold text-white">
                    @if($isBlocked) Diblokir
                    @elseif($isPending) Menunggu Penilaian
                    @elseif($isPassed) Lulus!
                    @else Tidak Lulus
                    @endif
                </h1>

                <p class="text-white/80 text-sm mt-1">
                    @if($isPending) Essay Anda sedang diperiksa oleh pengawas.
                    @elseif($isBlocked) Akses Anda diblokir karena melanggar aturan ujian.
                    @else Hasil ujian telah diproses.
                    @endif
                </p>
            </div>

            <div class="px-8 py-6 space-y-6">

                {{-- Skor besar --}}
                @if($participant->score !== null)
                    <div class="text-center">
                        <p class="text-6xl font-extrabold {{ $isPassed ? 'text-emerald-600' : 'text-red-600' }}">
                            {{ number_format($participant->score, 1) }}
                        </p>
                        <p class="text-slate-400 text-sm mt-1">
                            Nilai KKM: {{ $participant->exam->passing_grade }}
                        </p>
                    </div>
                @endif

                {{-- Statistik --}}
                <div class="grid grid-cols-3 gap-3">
                    <div class="text-center bg-slate-50 rounded-xl p-3">
                        <p class="text-xl font-bold text-slate-900">{{ $participant->total_correct ?? 0 }}</p>
                        <p class="text-xs text-slate-500 mt-0.5">Jawaban Benar</p>
                    </div>
                    <div class="text-center bg-slate-50 rounded-xl p-3">
                        <p class="text-xl font-bold text-slate-900">{{ $participant->total_questions ?? 0 }}</p>
                        <p class="text-xs text-slate-500 mt-0.5">Total Soal</p>
                    </div>
                    <div class="text-center bg-slate-50 rounded-xl p-3">
                        <p class="text-xl font-bold {{ $participant->violation_score > 0 ? 'text-red-600' : 'text-slate-900' }}">
                            {{ $participant->violation_score }}
                        </p>
                        <p class="text-xs text-slate-500 mt-0.5">Skor Pelanggaran</p>
                    </div>
                </div>

                {{-- Info waktu --}}
                <div class="space-y-2 text-sm">
                    <div class="flex items-center justify-between py-2 border-b border-slate-100">
                        <span class="text-slate-500">Peserta</span>
                        <span class="font-semibold text-slate-900">{{ $participant->name }}</span>
                    </div>
                    <div class="flex items-center justify-between py-2 border-b border-slate-100">
                        <span class="text-slate-500">Ujian</span>
                        <span class="font-semibold text-slate-900">{{ $participant->exam->title }}</span>
                    </div>
                    @if($participant->started_at)
                        <div class="flex items-center justify-between py-2 border-b border-slate-100">
                            <span class="text-slate-500">Mulai</span>
                            <span class="text-slate-900">{{ $participant->started_at->format('d M Y, H:i') }}</span>
                        </div>
                    @endif
                    @if($participant->submitted_at)
                        <div class="flex items-center justify-between py-2 border-b border-slate-100">
                            <span class="text-slate-500">Selesai</span>
                            <span class="text-slate-900">{{ $participant->submitted_at->format('d M Y, H:i') }}</span>
                        </div>
                        @if($participant->started_at)
                            <div class="flex items-center justify-between py-2">
                                <span class="text-slate-500">Durasi</span>
                                <span class="text-slate-900">
                                    {{ floor($participant->started_at->diffInMinutes($participant->submitted_at)) }} menit
                                </span>
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        {{-- Review Jawaban (hanya jika ujian sudah closed) --}}
        @if($showAnswers && $answers)
            <div class="bg-white rounded-2xl shadow border border-slate-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h2 class="font-semibold text-slate-900">Review Jawaban</h2>
                </div>
                <div class="p-6 space-y-4">
                    @foreach($answers as $i => $answer)
                        <div class="p-4 rounded-xl border
                                    {{ $answer->is_correct === true  ? 'bg-emerald-50 border-emerald-200' : '' }}
                                    {{ $answer->is_correct === false ? 'bg-red-50 border-red-200' : '' }}
                                    {{ $answer->is_correct === null  ? 'bg-amber-50 border-amber-200' : '' }}">
                            <div class="flex items-start justify-between gap-2 mb-2">
                                <p class="text-sm font-medium text-slate-900">
                                    <span class="text-slate-400">{{ $i + 1 }}.</span>
                                    {{ Str::limit($answer->question->question_text, 120) }}
                                </p>
                                <span class="shrink-0 text-lg">
                                    @if($answer->is_correct === true) ✅
                                    @elseif($answer->is_correct === false) ❌
                                    @else ⏳
                                    @endif
                                </span>
                            </div>
                            @if($answer->selectedOption)
                                <p class="text-xs text-slate-600">
                                    Jawaban: <strong>{{ $answer->selectedOption->option_text }}</strong>
                                </p>
                            @elseif($answer->essay_answer)
                                <p class="text-xs text-slate-600 mt-1">
                                    {{ Str::limit($answer->essay_answer, 200) }}
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <p class="text-center text-xs text-slate-400 pb-4">
            Terima kasih telah mengikuti ujian. Hasil ini telah tercatat di sistem.
        </p>
    </div>
</div>
@endsection
