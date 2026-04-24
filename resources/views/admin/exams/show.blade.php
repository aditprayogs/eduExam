@extends('layouts.app')

@section('title', $exam->title)
@section('page-title', Str::limit($exam->title, 50))

@section('breadcrumb')
    <a href="{{ route('admin.exams.index') }}" class="hover:text-slate-600">Ujian</a>
    <span class="mx-1">/</span>
    <span class="text-slate-600">{{ Str::limit($exam->title, 40) }}</span>
@endsection

@section('topbar-actions')
    {{-- Ubah Status --}}
    @if($exam->status === 'draft')
        <form method="POST" action="{{ route('admin.exams.change-status', $exam) }}" class="inline">
            @csrf @method('PATCH')
            <input type="hidden" name="status" value="active">
            <button type="submit"
                    onclick="return confirm('Aktifkan ujian ini? Pastikan soal dan passcode sudah siap.')"
                    class="flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-semibold transition-colors shadow-sm">
                ▶ Aktifkan
            </button>
        </form>
    @elseif($exam->status === 'active')
        <form method="POST" action="{{ route('admin.exams.change-status', $exam) }}" class="inline">
            @csrf @method('PATCH')
            <input type="hidden" name="status" value="closed">
            <button type="submit"
                    onclick="return confirm('Tutup ujian ini? Peserta yang sedang mengerjakan akan otomatis disubmit.')"
                    class="flex items-center gap-2 px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-sm font-semibold transition-colors shadow-sm">
                ■ Tutup Ujian
            </button>
        </form>
    @endif

    @if($exam->status !== 'active')
        <a href="{{ route('admin.exams.edit', $exam) }}"
           class="flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-200 text-slate-700 text-sm font-medium hover:bg-slate-50 transition-colors">
            Edit
        </a>
    @endif
@endsection

@section('content')

{{-- Status banner --}}
<div class="mb-4 flex items-center gap-3 p-4 rounded-xl
    {{ $exam->status === 'active' ? 'bg-emerald-50 border border-emerald-200' : '' }}
    {{ $exam->status === 'draft'  ? 'bg-slate-50  border border-slate-200'   : '' }}
    {{ $exam->status === 'closed' ? 'bg-rose-50   border border-rose-200'    : '' }}">
    <span class="w-2 h-2 rounded-full
        {{ $exam->status === 'active' ? 'bg-emerald-500 animate-pulse' : '' }}
        {{ $exam->status === 'draft'  ? 'bg-slate-400'                 : '' }}
        {{ $exam->status === 'closed' ? 'bg-rose-500'                  : '' }}"></span>
    <span class="text-sm font-medium
        {{ $exam->status === 'active' ? 'text-emerald-700' : '' }}
        {{ $exam->status === 'draft'  ? 'text-slate-600'   : '' }}
        {{ $exam->status === 'closed' ? 'text-rose-700'    : '' }}">
        Status: {{ match($exam->status) { 'active' => 'Aktif', 'draft' => 'Draft', 'closed' => 'Ditutup' } }}
    </span>
</div>

{{-- Stat cards --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    @foreach([
        ['label' => 'Soal', 'value' => $stats['questions']],
        ['label' => 'Passcode', 'value' => $stats['passcodes']],
        ['label' => 'Sedang Ujian', 'value' => $stats['ongoing']],
        ['label' => 'Selesai', 'value' => $stats['completed']],
    ] as $s)
        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 text-center">
            <p class="text-2xl font-bold text-slate-900">{{ $s['value'] }}</p>
            <p class="text-xs text-slate-400 mt-0.5">{{ $s['label'] }}</p>
        </div>
    @endforeach
</div>

{{-- Tab navigasi --}}
<div class="flex gap-2 mb-5 border-b border-slate-200 pb-0"
     x-data="{ activeTab: '{{ request()->has('tab') ? request('tab') : 'info' }}' }">
    @foreach(['info' => 'Informasi', 'questions' => 'Soal', 'passcodes' => 'Passcode', 'results' => 'Hasil'] as $key => $label)
        <button @click="activeTab = '{{ $key }}'"
                :class="activeTab === '{{ $key }}' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                class="px-4 py-2.5 text-sm font-medium border-b-2 -mb-px transition-colors">
            {{ $label }}
        </button>
    @endforeach

    {{-- Tab: Informasi --}}
    <div x-show="activeTab === 'info'" class="w-full">
        <div class="mt-5 bg-white rounded-2xl border border-slate-100 shadow-sm p-6 space-y-4">
            @foreach([
                ['label' => 'Judul', 'value' => $exam->title],
                ['label' => 'Deskripsi', 'value' => $exam->description ?: '-'],
                ['label' => 'Durasi', 'value' => $exam->duration_minutes . ' menit'],
                ['label' => 'Nilai KKM', 'value' => $exam->passing_grade . '%'],
                ['label' => 'Maks. Pelanggaran', 'value' => $exam->max_violation_score],
                ['label' => 'Acak Soal', 'value' => $exam->shuffle_questions ? 'Ya' : 'Tidak'],
                ['label' => 'Acak Jawaban', 'value' => $exam->shuffle_choices ? 'Ya' : 'Tidak'],
                ['label' => 'Dibuat', 'value' => $exam->created_at->format('d M Y, H:i')],
            ] as $row)
                <div class="flex items-start justify-between py-2 border-b border-slate-100 last:border-0 text-sm">
                    <span class="text-slate-500 w-40 shrink-0">{{ $row['label'] }}</span>
                    <span class="text-slate-900 font-medium flex-1">{{ $row['value'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>

{{-- Quick actions sidebar --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <a href="{{ route('admin.questions.index', $exam) }}"
       class="flex items-center gap-4 p-5 bg-white rounded-2xl border border-slate-100 shadow-sm hover:shadow-md hover:border-indigo-200 transition-all group">
        <div class="w-10 h-10 rounded-xl bg-indigo-100 flex items-center justify-center group-hover:bg-indigo-200 transition-colors">
            <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div>
            <p class="font-semibold text-slate-900 text-sm">Kelola Soal</p>
            <p class="text-xs text-slate-400">{{ $stats['questions'] }} soal</p>
        </div>
    </a>

    <a href="{{ route('admin.passcodes.index', $exam) }}"
       class="flex items-center gap-4 p-5 bg-white rounded-2xl border border-slate-100 shadow-sm hover:shadow-md hover:border-indigo-200 transition-all group">
        <div class="w-10 h-10 rounded-xl bg-amber-100 flex items-center justify-center group-hover:bg-amber-200 transition-colors">
            <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
            </svg>
        </div>
        <div>
            <p class="font-semibold text-slate-900 text-sm">Passcode</p>
            <p class="text-xs text-slate-400">{{ $stats['passcodes'] }} kode akses</p>
        </div>
    </a>

    @if($exam->status === 'active')
        <a href="{{ route('admin.monitor.index', $exam) }}"
           class="flex items-center gap-4 p-5 bg-white rounded-2xl border border-emerald-200 shadow-sm hover:shadow-md transition-all group">
            <div class="w-10 h-10 rounded-xl bg-emerald-100 flex items-center justify-center">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
            </div>
            <div>
                <p class="font-semibold text-emerald-700 text-sm">Monitor Live</p>
                <p class="text-xs text-emerald-500">{{ $stats['ongoing'] }} sedang mengerjakan</p>
            </div>
        </a>
    @else
        <a href="{{ route('admin.results.index', $exam) }}"
           class="flex items-center gap-4 p-5 bg-white rounded-2xl border border-slate-100 shadow-sm hover:shadow-md hover:border-indigo-200 transition-all group">
            <div class="w-10 h-10 rounded-xl bg-violet-100 flex items-center justify-center group-hover:bg-violet-200 transition-colors">
                <svg class="w-5 h-5 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
            </div>
            <div>
                <p class="font-semibold text-slate-900 text-sm">Lihat Hasil</p>
                <p class="text-xs text-slate-400">{{ $stats['completed'] }} peserta selesai</p>
            </div>
        </a>
    @endif
</div>
@endsection
