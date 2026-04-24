@extends('layouts.exam')

@section('title', 'Soal ' . ($index + 1) . ' — ' . $exam->title)
@section('exam-name', $exam->title)

@section('exam-header-center')
    {{-- Timer --}}
    <div class="flex items-center gap-2 bg-white/10 rounded-lg px-3 py-1.5">
        <svg class="w-4 h-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span id="exam-timer" class="text-white font-mono font-bold text-sm">
            @php
                $h = floor($remaining / 3600);
                $m = floor(($remaining % 3600) / 60);
                $s = $remaining % 60;
                echo $h > 0
                    ? sprintf('%02d:%02d:%02d', $h, $m, $s)
                    : sprintf('%02d:%02d', $m, $s);
            @endphp
        </span>
    </div>
@endsection

@section('exam-header-right')
    {{-- Progress --}}
    <span class="text-slate-300 text-xs hidden sm:block">
        {{ $index + 1 }} / {{ count($order) }}
    </span>

    {{-- Submit button --}}
    <button onclick="document.getElementById('submit-modal').classList.remove('hidden')"
            class="px-3 py-1.5 rounded-lg bg-red-500 hover:bg-red-400 text-white text-xs font-semibold transition-colors">
        Selesai
    </button>
@endsection

@section('content')
<div class="max-w-4xl mx-auto p-4 pt-6 flex flex-col lg:flex-row gap-6">

    {{-- ── Soal utama ─────────────────────────────────────────── --}}
    <div class="flex-1 min-w-0">
        <div class="bg-white rounded-2xl shadow border border-slate-100 overflow-hidden">

            {{-- Header soal --}}
            <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-slate-50">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 rounded-full bg-indigo-600 flex items-center justify-center text-white text-sm font-bold">
                        {{ $index + 1 }}
                    </span>
                    <div>
                        <p class="text-xs text-slate-400">Soal {{ $index + 1 }} dari {{ count($order) }}</p>
                        <p class="text-xs text-slate-500">
                            {{ match($question->type) {
                                'multiple_choice' => 'Pilihan Ganda',
                                'true_false'      => 'Benar / Salah',
                                'essay'           => 'Uraian',
                                default           => $question->type,
                            } }}
                            · {{ $question->points }} poin
                        </p>
                    </div>
                </div>
            </div>

            <div class="p-6 space-y-6">
                {{-- Teks soal --}}
                <div class="text-slate-900 text-base leading-relaxed">
                    {!! nl2br(e($question->question_text)) !!}
                </div>

                {{-- Gambar soal --}}
                @if($question->image_path)
                    <div class="rounded-xl overflow-hidden border border-slate-200">
                        <img src="{{ Storage::url($question->image_path) }}"
                             alt="Gambar soal"
                             class="max-w-full h-auto max-h-80 object-contain mx-auto block">
                    </div>
                @endif

                {{-- Form jawaban --}}
                <form id="answer-form" method="POST" action="{{ route('exam.answer.store') }}">
                    @csrf
                    <input type="hidden" name="question_id" value="{{ $question->id }}">
                    <input type="hidden" name="current_index" value="{{ $index }}">

                    @if(in_array($question->type, ['multiple_choice', 'true_false']))
                        {{-- Pilihan ganda --}}
                        <div class="space-y-3">
                            @foreach($question->options as $opt)
                                <label class="flex items-start gap-3 p-4 rounded-xl border cursor-pointer transition-all
                                              hover:border-indigo-300 hover:bg-indigo-50
                                              {{ $existingAnswer?->selected_option_id === $opt->id
                                                 ? 'border-indigo-500 bg-indigo-50 ring-2 ring-indigo-500/30'
                                                 : 'border-slate-200 bg-white' }}"
                                       id="option-label-{{ $opt->id }}">
                                    <input type="radio"
                                           name="selected_option_id"
                                           value="{{ $opt->id }}"
                                           {{ $existingAnswer?->selected_option_id === $opt->id ? 'checked' : '' }}
                                           class="mt-0.5 w-4 h-4 text-indigo-600 border-slate-300 focus:ring-indigo-500 shrink-0">
                                    <span class="text-slate-800 text-sm leading-relaxed">{{ $opt->option_text }}</span>
                                </label>
                            @endforeach
                        </div>

                    @elseif($question->type === 'essay')
                        {{-- Essay --}}
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-2">Jawaban Anda:</label>
                            <textarea name="answer_text"
                                      rows="8"
                                      placeholder="Tulis jawaban Anda di sini..."
                                      style="-webkit-user-select: text; user-select: text;"
                                      class="w-full px-4 py-3 rounded-xl border border-slate-200 text-slate-900 placeholder-slate-400
                                             focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent
                                             resize-y text-sm">{{ $existingAnswer?->answer_text }}</textarea>
                        </div>
                    @endif
                </form>
            </div>
        </div>

        {{-- Navigasi bawah --}}
        <div class="mt-4 flex items-center justify-between gap-3">
            @if($index > 0)
                <a href="{{ route('exam.question', ['index' => $index - 1]) }}"
                   class="flex items-center gap-2 px-5 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 text-sm font-medium
                          hover:border-slate-300 hover:bg-slate-50 transition-colors shadow-sm">
                    ← Sebelumnya
                </a>
            @else
                <div></div>
            @endif

            <button id="btn-save" type="button" data-action="save"
                    class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold
                           transition-colors shadow-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:opacity-60">
                Simpan Jawaban
            </button>

            @if($index < count($order) - 1)
                <button id="btn-next" type="button" data-action="save_next"
                        class="flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-sm font-medium
                               transition-colors shadow-sm disabled:opacity-60">
                    Berikutnya →
                </button>
            @else
                <button id="btn-next" type="button" data-action="save_finish"
                        class="flex items-center gap-2 px-5 py-2.5 rounded-xl bg-green-600 hover:bg-green-500 text-white text-sm font-semibold
                               transition-colors shadow-sm">
                    Selesai ✓
                </button>
            @endif
        </div>
    </div>

    {{-- ── Panel navigasi soal (samping) ────────────────────── --}}
    <div class="w-full lg:w-48 shrink-0">
        <div class="bg-white rounded-2xl shadow border border-slate-100 p-4 sticky top-20">
            <p class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Navigasi Soal</p>
            <div class="grid grid-cols-5 lg:grid-cols-4 gap-1.5">
                @foreach($order as $i => $qId)
                    @php
                        $isAnswered = in_array($qId, $answeredIds);
                        $isCurrent  = $i === $index;
                    @endphp
                    <a href="{{ route('exam.question', ['index' => $i]) }}"
                       class="w-full aspect-square flex items-center justify-center rounded-lg text-xs font-semibold transition-colors
                              {{ $isCurrent  ? 'bg-indigo-600 text-white ring-2 ring-indigo-400' : '' }}
                              {{ !$isCurrent && $isAnswered  ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : '' }}
                              {{ !$isCurrent && !$isAnswered ? 'bg-slate-100 text-slate-500 hover:bg-slate-200' : '' }}">
                        {{ $i + 1 }}
                    </a>
                @endforeach
            </div>

            <div class="mt-4 space-y-1.5">
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <div class="w-3 h-3 rounded bg-indigo-600"></div> Soal ini
                </div>
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <div class="w-3 h-3 rounded bg-emerald-100 border border-emerald-200"></div> Sudah dijawab
                </div>
                <div class="flex items-center gap-2 text-xs text-slate-500">
                    <div class="w-3 h-3 rounded bg-slate-100 border border-slate-200"></div> Belum dijawab
                </div>
            </div>

            {{-- Progres --}}
            @php $answered = count($answeredIds); $total = count($order); @endphp
            <div class="mt-4 pt-4 border-t border-slate-100">
                <div class="flex justify-between text-xs text-slate-500 mb-1">
                    <span>Dijawab</span>
                    <span>{{ $answered }}/{{ $total }}</span>
                </div>
                <div class="h-1.5 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full bg-emerald-500 rounded-full transition-all"
                         style="width: {{ $total > 0 ? round(($answered/$total)*100) : 0 }}%"></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── Modal Konfirmasi Submit ───────────────────────────── --}}
<div id="submit-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60">
    <div class="bg-white rounded-2xl shadow-2xl p-6 w-full max-w-sm">
        <div class="text-center mb-5">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-amber-100 mb-3">
                <svg class="w-8 h-8 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.962-.833-2.732 0L3.34 16.5c-.77.833.192 2.5 1.732 2.5z"/>
                </svg>
            </div>
            <h3 class="text-lg font-bold text-slate-900">Selesaikan Ujian?</h3>
            <p class="text-sm text-slate-500 mt-1">
                Anda telah menjawab <strong>{{ count($answeredIds) }}</strong> dari
                <strong>{{ count($order) }}</strong> soal.
                @if(count($answeredIds) < count($order))
                    <span class="text-amber-600">
                        Masih ada {{ count($order) - count($answeredIds) }} soal belum dijawab.
                    </span>
                @endif
            </p>
        </div>

        <div class="flex gap-3">
            <button onclick="document.getElementById('submit-modal').classList.add('hidden')"
                    class="flex-1 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-sm font-medium hover:bg-slate-50 transition-colors">
                Kembali
            </button>
            <form method="POST" action="{{ route('exam.submit') }}" class="flex-1">
                @csrf
                <button type="submit"
                        id="btn-final-submit"
                        class="w-full py-2.5 rounded-xl bg-red-600 hover:bg-red-500 text-white text-sm font-bold transition-colors">
                    Ya, Selesaikan
                </button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
{{-- Inject konfigurasi URL untuk exam-monitor.js --}}
<script>
    window.EXAM_MONITOR_CONFIG = {
        reportUrl   : @json(route('exam.violation.store')),
        heartbeatUrl: @json(route('exam.heartbeat')),
        blockedUrl  : @json(route('exam.blocked')),
    };
</script>
{{-- Anti-cheat monitor (file statis di public/js — tidak melalui Vite agar selalu berjalan) --}}
<script src="{{ asset('js/exam-monitor.js') }}"></script>

<script>
(function () {
    'use strict';

    const ANSWER_URL  = @json(route('exam.answer.store'));
    const CSRF_TOKEN  = document.querySelector('meta[name="csrf-token"]').content;
    const CURRENT_IDX = {{ $index }};
    const TOTAL       = {{ count($order) }};
    const NEXT_URL    = CURRENT_IDX < TOTAL - 1
                        ? @json(route('exam.question', ['index' => $index + 1]))
                        : null;
    const BLOCKED_URL = @json(route('exam.blocked'));

    // ── Highlight pilihan radio aktif ───────────────────────────────
    document.querySelectorAll('input[type="radio"]').forEach(radio => {
        radio.addEventListener('change', function () {
            document.querySelectorAll('[id^="option-label-"]').forEach(label => {
                label.classList.remove('border-indigo-500', 'bg-indigo-50', 'ring-2', 'ring-indigo-500/30');
                label.classList.add('border-slate-200', 'bg-white');
            });
            const label = document.getElementById('option-label-' + this.value);
            if (label) {
                label.classList.add('border-indigo-500', 'bg-indigo-50', 'ring-2', 'ring-indigo-500/30');
                label.classList.remove('border-slate-200', 'bg-white');
            }
        });
    });

    // ── Submit jawaban via AJAX ─────────────────────────────────────
    async function submitAnswer(action) {
        const form     = document.getElementById('answer-form');
        const btnSave  = document.getElementById('btn-save');
        const btnNext  = document.getElementById('btn-next');
        const formData = new FormData(form);

        if (btnSave) btnSave.disabled = true;
        if (btnNext) btnNext.disabled = true;

        let res;
        try {
            res = await fetch(ANSWER_URL, {
                method : 'POST',
                headers: {
                    'X-CSRF-TOKEN'    : CSRF_TOKEN,
                    'Accept'          : 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            });
        } catch (_) {
            // Koneksi gagal total — re-enable tombol, diam saja (heartbeat akan detect)
            if (btnSave) btnSave.disabled = false;
            if (btnNext) btnNext.disabled = false;
            return;
        }

        // Jika response adalah redirect ke halaman blocked (middleware redirect)
        if (res.redirected && res.url.includes('blocked')) {
            window.location.replace(BLOCKED_URL);
            return;
        }

        // Jika status 403/401/419 — kemungkinan sesi expired atau diblokir
        if (res.status === 403 || res.status === 401 || res.status === 419) {
            window.location.replace(BLOCKED_URL);
            return;
        }

        let data;
        try {
            data = await res.json();
        } catch (_) {
            // Bukan JSON (mungkin HTML redirect) — diam saja
            if (btnSave) btnSave.disabled = false;
            if (btnNext) btnNext.disabled = false;
            return;
        }

        if (!res.ok || !data.success) {
            // Error dari server — re-enable saja, tidak perlu alert
            if (btnSave) btnSave.disabled = false;
            if (btnNext) btnNext.disabled = false;
            return;
        }

        // Navigasi sesuai action
        if (action === 'save_next' && NEXT_URL) {
            window.location.href = NEXT_URL;
        } else if (action === 'save_finish') {
            const modal = document.getElementById('submit-modal');
            if (modal) modal.classList.remove('hidden');
            if (btnSave) btnSave.disabled = false;
            if (btnNext) btnNext.disabled = false;
        } else {
            // Simpan saja — feedback visual
            if (btnSave) {
                btnSave.textContent = '✓ Tersimpan';
                btnSave.classList.add('bg-emerald-600');
                btnSave.classList.remove('bg-indigo-600');
                setTimeout(() => {
                    btnSave.textContent = 'Simpan Jawaban';
                    btnSave.classList.remove('bg-emerald-600');
                    btnSave.classList.add('bg-indigo-600');
                    btnSave.disabled = false;
                }, 1200);
            }
            if (btnNext) btnNext.disabled = false;
        }
    }

    // ── Pasang event listener tombol ────────────────────────────────
    const btnSave = document.getElementById('btn-save');
    const btnNext = document.getElementById('btn-next');
    if (btnSave) btnSave.addEventListener('click', () => submitAnswer(btnSave.dataset.action));
    if (btnNext) btnNext.addEventListener('click', () => submitAnswer(btnNext.dataset.action));

})();
</script>
@endpush

