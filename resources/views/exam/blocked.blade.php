@extends('layouts.exam')

@section('title', 'Terblokir — EduExam')
@section('exam-name', 'EduExam')

@section('content')
<div class="min-h-screen flex items-center justify-center p-4 bg-slate-50">
    <div class="w-full max-w-md text-center">

        <div class="bg-white rounded-2xl shadow-xl border border-slate-100 p-8">

            {{-- Icon --}}
            <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-red-100 mb-6">
                <svg class="w-12 h-12 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                </svg>
            </div>

            <h1 class="text-2xl font-bold text-slate-900 mb-2">Akses Diblokir</h1>
            <p class="text-slate-500 text-sm mb-6">
                Akses ujian Anda telah diblokir karena melebihi batas skor pelanggaran.
            </p>

            @if($participant)
                <div class="bg-slate-50 rounded-xl p-4 text-left space-y-3 mb-6">
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-500">Peserta</span>
                        <span class="font-semibold text-slate-900">{{ $participant->name }}</span>
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-500">Ujian</span>
                        <span class="font-semibold text-slate-900">{{ $participant->exam->title }}</span>
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-slate-500">Skor pelanggaran</span>
                        <span class="font-bold text-red-600">{{ $participant->violation_score }} / {{ $participant->exam->max_violation_score }}</span>
                    </div>
                    @if($participant->block_reason)
                        <div class="flex items-start justify-between text-sm gap-4">
                            <span class="text-slate-500 shrink-0">Alasan</span>
                            <span class="text-slate-900 text-right">{{ $participant->block_reason }}</span>
                        </div>
                    @endif
                </div>
            @endif

            <div class="bg-amber-50 rounded-xl p-4 border border-amber-200 text-left mb-6">
                <p class="text-sm font-semibold text-amber-800 mb-1">Apa yang harus dilakukan?</p>
                <p class="text-xs text-amber-700">
                    Hubungi pengawas ujian untuk meminta pengaktifan kembali akses Anda.
                    Setelah pengawas membuka blokir, halaman ini akan otomatis melanjutkan ujian Anda.
                </p>
            </div>

            {{-- Status polling indicator --}}
            <div id="poll-indicator" class="flex items-center justify-center gap-2 text-sm text-slate-400 mb-4">
                <span class="inline-block w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                <span id="poll-text">Menunggu pengawas membuka blokir...</span>
            </div>

        </div>
    </div>
</div>

{{-- Overlay saat unblocked (sebelum redirect) --}}
<div id="unblock-overlay" class="hidden fixed inset-0 z-50 bg-slate-900/90 flex flex-col items-center justify-center gap-4">
    <div class="w-16 h-16 rounded-full bg-emerald-500 flex items-center justify-center">
        <svg class="w-9 h-9 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
        </svg>
    </div>
    <p class="text-white text-lg font-bold">Blokir Dibuka!</p>
    <p class="text-slate-300 text-sm">Melanjutkan ujian Anda...</p>
    <div class="flex gap-1 mt-2">
        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-bounce" style="animation-delay:0ms"></span>
        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-bounce" style="animation-delay:150ms"></span>
        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-bounce" style="animation-delay:300ms"></span>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    const POLL_URL   = @json(route('exam.poll-status'));
    const POLL_MS    = 4000; // polling setiap 4 detik
    let   pollCount  = 0;
    let   pollTimer  = null;

    function poll() {
        fetch(POLL_URL, {
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        })
        .then(res => res.ok ? res.json() : null)
        .then(data => {
            if (!data) return;

            if (data.status === 'unblocked' && data.redirect) {
                // Tampilkan overlay "Blokir Dibuka!" lalu redirect
                document.getElementById('unblock-overlay').classList.remove('hidden');
                clearInterval(pollTimer);
                setTimeout(() => {
                    window.location.replace(data.redirect);
                }, 1500);
                return;
            }

            // Update teks indikator
            pollCount++;
            const dots = '.'.repeat((pollCount % 3) + 1);
            const el = document.getElementById('poll-text');
            if (el) el.textContent = 'Menunggu pengawas membuka blokir' + dots;
        })
        .catch(() => { /* silent */ });
    }

    // Mulai polling
    pollTimer = setInterval(poll, POLL_MS);

    // Poll pertama kali setelah 1 detik
    setTimeout(poll, 1000);

    // Cleanup saat user navigasi manual
    window.addEventListener('beforeunload', () => clearInterval(pollTimer));
})();
</script>
@endpush
