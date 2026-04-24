@extends('layouts.exam')

@section('title', 'Persiapan Ujian — ' . $participant->exam->title)
@section('exam-name', $participant->exam->title)

@section('content')
<div class="min-h-screen flex items-center justify-center p-4 bg-gradient-to-br from-slate-50 to-indigo-50">

    <div class="w-full max-w-lg">

        {{-- Welcome card --}}
        <div class="bg-white rounded-2xl shadow-xl border border-slate-100 overflow-hidden">

            {{-- Header berwarna --}}
            <div class="bg-gradient-to-r from-indigo-600 to-violet-600 px-8 py-6">
                <p class="text-indigo-200 text-sm font-medium mb-1">Selamat datang,</p>
                <h1 class="text-white text-2xl font-bold">{{ $participant->name }}</h1>
                <p class="text-indigo-200 text-sm mt-1">{{ $participant->email }}</p>
            </div>

            <div class="px-8 py-6 space-y-6">

                {{-- Info ujian --}}
                <div>
                    <h2 class="text-lg font-bold text-slate-900 mb-4">{{ $participant->exam->title }}</h2>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="bg-slate-50 rounded-xl p-4 text-center">
                            <p class="text-2xl font-bold text-indigo-600">{{ $participant->exam->duration_minutes }}</p>
                            <p class="text-xs text-slate-500 mt-1">Menit</p>
                        </div>
                        <div class="bg-slate-50 rounded-xl p-4 text-center">
                            <p class="text-2xl font-bold text-indigo-600">{{ $participant->total_questions ?? count($participant->question_order ?? []) }}</p>
                            <p class="text-xs text-slate-500 mt-1">Soal</p>
                        </div>
                        <div class="bg-slate-50 rounded-xl p-4 text-center">
                            <p class="text-2xl font-bold text-indigo-600">{{ $participant->exam->passing_grade }}</p>
                            <p class="text-xs text-slate-500 mt-1">Nilai Lulus</p>
                        </div>
                        <div class="bg-slate-50 rounded-xl p-4 text-center">
                            <p class="text-2xl font-bold text-red-500">{{ $participant->exam->max_violation_score }}</p>
                            <p class="text-xs text-slate-500 mt-1">Maks. Pelanggaran</p>
                        </div>
                    </div>
                </div>

                {{-- Aturan --}}
                <div class="bg-amber-50 rounded-xl p-4 border border-amber-200">
                    <p class="font-semibold text-amber-800 text-sm mb-2">Aturan Ujian:</p>
                    <ul class="space-y-1.5 text-xs text-amber-700">
                        <li class="flex items-start gap-2">
                            <span class="shrink-0 mt-0.5">⚠️</span>
                            <span>Dilarang berpindah tab atau jendela browser</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="shrink-0 mt-0.5">⚠️</span>
                            <span>Dilarang membuka developer tools (F12)</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="shrink-0 mt-0.5">⚠️</span>
                            <span>Dilarang menyalin teks soal (Ctrl+C)</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="shrink-0 mt-0.5">⚠️</span>
                            <span>Setiap pelanggaran akan menambah skor pelanggaran</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="shrink-0 mt-0.5">🚫</span>
                            <span>Melebihi batas pelanggaran akan otomatis memblokir akses Anda</span>
                        </li>
                    </ul>
                </div>

                {{-- Tombol mulai --}}
                <form method="POST" action="{{ route('exam.start') }}">
                    @csrf
                    <button type="submit"
                            id="btn-start-exam"
                            class="w-full py-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-base
                                   transition-all duration-150 shadow-lg shadow-indigo-200 focus:outline-none
                                   focus:ring-2 focus:ring-indigo-500 active:scale-[0.99]">
                        Mulai Ujian Sekarang →
                    </button>
                </form>

                <p class="text-center text-xs text-slate-400">
                    Pastikan Anda siap. Waktu akan berjalan setelah menekan tombol di atas.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
