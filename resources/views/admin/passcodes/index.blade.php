@extends('layouts.app')

@section('title', 'Kode Ujian — ' . $exam->title)
@section('page-title', 'Kode Ujian')

@section('breadcrumb')
    <a href="{{ route('admin.exams.index') }}" class="hover:text-slate-600">Ujian</a>
    <span class="mx-1">/</span>
    <a href="{{ route('admin.exams.show', $exam) }}" class="hover:text-slate-600">{{ Str::limit($exam->title, 30) }}</a>
    <span class="mx-1">/</span>
    <span class="text-slate-600">Kode Ujian</span>
@endsection

@section('topbar-actions')
    <a href="{{ route('admin.exams.show', $exam) }}"
       class="flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm hover:bg-slate-50 transition-colors">
        ← Kembali
    </a>
@endsection

@section('content')
<div class="max-w-2xl space-y-6">

    {{-- Info kode ujian aktif --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold text-slate-800">Kode Akses Ujian</h2>
                @if($passcode->is_active)
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        Aktif
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-500">
                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                        Nonaktif
                    </span>
                @endif
            </div>
        </div>

        <div class="p-6">
            {{-- Kode besar --}}
            <div class="flex flex-col items-center justify-center py-8 gap-4">
                <p class="text-sm text-slate-400">Bagikan kode ini kepada seluruh peserta ujian</p>
                <div id="passcode-display"
                     class="text-5xl font-black tracking-[0.25em] text-indigo-600 font-mono select-all">
                    {{ $passcode->code }}
                </div>
                <div class="flex items-center gap-2">
                    <button onclick="copyCode()"
                            class="flex items-center gap-2 px-4 py-2 rounded-xl border border-indigo-200 text-indigo-600 text-sm font-medium hover:bg-indigo-50 transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                        </svg>
                        <span id="copy-label">Salin Kode</span>
                    </button>
                </div>
            </div>

            {{-- Info masa berlaku --}}
            <div class="border-t border-slate-100 pt-4 grid grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="text-xs text-slate-400 mb-0.5">Dibuat</p>
                    <p class="font-medium text-slate-700">{{ $passcode->created_at->format('d M Y, H:i') }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-400 mb-0.5">Masa Berlaku</p>
                    <p class="font-medium {{ $passcode->expires_at && $passcode->expires_at->isPast() ? 'text-red-600' : 'text-slate-700' }}">
                        @if($passcode->expires_at)
                            {{ $passcode->expires_at->format('d M Y, H:i') }}
                            @if($passcode->expires_at->isPast())
                                <span class="text-xs text-red-500">(Kedaluwarsa)</span>
                            @else
                                <span class="text-xs text-slate-400">({{ $passcode->expires_at->diffForHumans() }})</span>
                            @endif
                        @else
                            <span class="text-slate-400">Tidak ada batas waktu</span>
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Statistik peserta --}}
    @php
        $participants = $exam->participants()->get();
        $stats = [
            'total'     => $participants->count(),
            'ongoing'   => $participants->where('status', 'ongoing')->count(),
            'completed' => $participants->where('status', 'completed')->count(),
            'blocked'   => $participants->where('is_blocked', true)->count(),
            'waiting'   => $participants->where('status', 'waiting')->count(),
        ];
    @endphp
    <div class="grid grid-cols-4 gap-3">
        @foreach([
            ['label' => 'Total',     'value' => $stats['total'],     'color' => 'text-slate-900'],
            ['label' => 'Mengerjakan','value' => $stats['ongoing'],  'color' => 'text-indigo-600'],
            ['label' => 'Selesai',   'value' => $stats['completed'], 'color' => 'text-emerald-600'],
            ['label' => 'Terblokir', 'value' => $stats['blocked'],   'color' => 'text-red-600'],
        ] as $s)
            <div class="bg-white rounded-xl border border-slate-100 shadow-sm p-3 text-center">
                <p class="text-xl font-bold {{ $s['color'] }}">{{ $s['value'] }}</p>
                <p class="text-xs text-slate-400 mt-0.5">{{ $s['label'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Update masa berlaku --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5">
        <h3 class="font-semibold text-slate-800 text-sm mb-3">Atur Masa Berlaku</h3>
        <form method="POST" action="{{ route('admin.passcodes.update-expiry', $exam) }}" class="flex items-end gap-3">
            @csrf
            @method('PATCH')
            <div class="flex-1">
                <label class="block text-xs text-slate-500 mb-1">Tanggal & Waktu Kedaluwarsa (kosongkan = tanpa batas)</label>
                <input type="datetime-local"
                       name="expires_at"
                       value="{{ $passcode->expires_at ? $passcode->expires_at->format('Y-m-d\TH:i') : '' }}"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <button type="submit"
                    class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold transition-colors">
                Simpan
            </button>
        </form>
    </div>

    {{-- Actions --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 space-y-3">
        <h3 class="font-semibold text-slate-800 text-sm">Aksi Kode</h3>

        <div class="flex flex-wrap gap-3">
            {{-- Toggle aktif --}}
            <form method="POST" action="{{ route('admin.passcodes.toggle-active', $exam) }}">
                @csrf
                @method('PATCH')
                <button type="submit"
                        class="flex items-center gap-2 px-4 py-2.5 rounded-xl border text-sm font-medium transition-colors
                               {{ $passcode->is_active
                                   ? 'border-amber-200 text-amber-700 hover:bg-amber-50'
                                   : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}">
                    @if($passcode->is_active)
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                        </svg>
                        Nonaktifkan Kode
                    @else
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        Aktifkan Kode
                    @endif
                </button>
            </form>

            {{-- Regenerate (dengan konfirmasi) --}}
            <button onclick="document.getElementById('regenerate-modal').classList.remove('hidden')"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-xl border border-red-200 text-red-600 text-sm font-medium hover:bg-red-50 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                Generate Kode Baru
            </button>
        </div>

        <p class="text-xs text-slate-400">
            ⚠ Menonaktifkan kode akan mencegah peserta baru masuk. Peserta yang sudah mengerjakan tidak terpengaruh.<br>
            ⚠ Generate kode baru akan menonaktifkan kode lama. Peserta yang sudah mengerjakan tidak terpengaruh.
        </p>
    </div>

    {{-- Daftar peserta yang sudah masuk --}}
    @if($participants->count() > 0)
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100">
            <h3 class="font-semibold text-slate-800 text-sm">Peserta yang Sudah Masuk</h3>
        </div>
        <div class="divide-y divide-slate-100">
            @foreach($participants->sortByDesc('created_at') as $p)
                <div class="px-5 py-3 flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-900">{{ $p->name }}</p>
                        <p class="text-xs text-slate-400">{{ $p->email }}</p>
                    </div>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full
                        {{ $p->is_blocked ? 'bg-red-100 text-red-700' : '' }}
                        {{ !$p->is_blocked && $p->status === 'ongoing'   ? 'bg-indigo-100 text-indigo-700' : '' }}
                        {{ !$p->is_blocked && $p->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : '' }}
                        {{ !$p->is_blocked && $p->status === 'waiting'   ? 'bg-slate-100 text-slate-600' : '' }}">
                        {{ $p->is_blocked ? 'Terblokir' : match($p->status) {
                            'ongoing'   => 'Mengerjakan',
                            'completed' => 'Selesai',
                            'waiting'   => 'Menunggu',
                            default     => $p->status,
                        } }}
                    </span>
                </div>
            @endforeach
        </div>
    </div>
    @endif

</div>

{{-- Modal Konfirmasi Regenerate --}}
<div id="regenerate-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60">
    <div class="bg-white rounded-2xl shadow-2xl p-6 w-full max-w-sm">
        <div class="text-center mb-5">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-full bg-red-100 mb-3">
                <svg class="w-7 h-7 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
            </div>
            <h3 class="text-base font-bold text-slate-900">Generate Kode Baru?</h3>
            <p class="text-sm text-slate-500 mt-1">
                Kode lama <strong>{{ $passcode->code }}</strong> akan diganti.<br>
                Peserta yang sudah mengerjakan <strong>tidak terpengaruh</strong>.
            </p>
        </div>
        <form method="POST" action="{{ route('admin.passcodes.regenerate', $exam) }}">
            @csrf
            <div class="mb-4">
                <label class="block text-xs text-slate-500 mb-1">Masa berlaku kode baru (opsional)</label>
                <input type="datetime-local" name="expires_at"
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-red-400">
            </div>
            <div class="flex gap-3">
                <button type="button"
                        onclick="document.getElementById('regenerate-modal').classList.add('hidden')"
                        class="flex-1 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-sm font-medium hover:bg-slate-50 transition-colors">
                    Batal
                </button>
                <button type="submit"
                        class="flex-1 py-2.5 rounded-xl bg-red-600 hover:bg-red-500 text-white text-sm font-bold transition-colors">
                    Ya, Generate
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function copyCode() {
    const code = '{{ $passcode->code }}';
    navigator.clipboard.writeText(code).then(() => {
        const label = document.getElementById('copy-label');
        label.textContent = '✓ Tersalin!';
        setTimeout(() => label.textContent = 'Salin Kode', 2000);
    });
}
</script>
@endpush
