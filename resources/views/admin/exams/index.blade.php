@extends('layouts.app')

@section('title', 'Daftar Ujian')
@section('page-title', 'Daftar Ujian')

@section('topbar-actions')
    <a href="{{ route('admin.exams.create') }}"
       class="flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold transition-colors shadow-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Buat Ujian Baru
    </a>
@endsection

@section('content')

{{-- Filter --}}
<form method="GET" class="bg-white rounded-xl border border-slate-100 shadow-sm p-4 mb-6 flex flex-wrap gap-3">
    <input type="text"
           name="search"
           value="{{ request('search') }}"
           placeholder="Cari judul ujian..."
           class="flex-1 min-w-48 px-4 py-2.5 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">

    <select name="status"
            class="px-4 py-2.5 rounded-lg border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white">
        <option value="">Semua Status</option>
        <option value="draft"  {{ request('status') === 'draft'  ? 'selected' : '' }}>Draft</option>
        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif</option>
        <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Ditutup</option>
    </select>

    <button type="submit"
            class="px-5 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-medium transition-colors">
        Cari
    </button>

    @if(request('search') || request('status'))
        <a href="{{ route('admin.exams.index') }}"
           class="px-5 py-2.5 rounded-lg border border-slate-200 text-slate-600 text-sm hover:bg-slate-50 transition-colors">
            Reset
        </a>
    @endif
</form>

{{-- Grid ujian --}}
@if($exams->isEmpty())
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-12 text-center">
        <div class="w-16 h-16 rounded-full bg-slate-100 flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/>
            </svg>
        </div>
        <p class="text-slate-500 font-medium">Belum ada ujian</p>
        <p class="text-slate-400 text-sm mt-1">Buat ujian pertama Anda untuk mulai.</p>
        <a href="{{ route('admin.exams.create') }}"
           class="mt-4 inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-500 transition-colors">
            Buat Ujian Baru
        </a>
    </div>
@else
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 mb-6">
        @foreach($exams as $exam)
            @php
                $statusColor = match($exam->status) {
                    'active' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                    'draft'  => 'bg-slate-100 text-slate-600 border-slate-200',
                    'closed' => 'bg-rose-100 text-rose-700 border-rose-200',
                    default  => 'bg-slate-100 text-slate-600',
                };
                $statusLabel = match($exam->status) {
                    'active' => 'Aktif', 'draft' => 'Draft', 'closed' => 'Ditutup', default => $exam->status,
                };
            @endphp
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden hover:shadow-md transition-shadow flex flex-col">
                <div class="p-5 flex-1">
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <h3 class="font-semibold text-slate-900 leading-snug flex-1">{{ $exam->title }}</h3>
                        <span class="shrink-0 text-xs font-medium px-2 py-1 rounded-full border {{ $statusColor }}">
                            @if($exam->status === 'active')
                                <span class="inline-block w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1 animate-pulse"></span>
                            @endif
                            {{ $statusLabel }}
                        </span>
                    </div>

                    @if($exam->description)
                        <p class="text-xs text-slate-400 mb-3 line-clamp-2">{{ $exam->description }}</p>
                    @endif

                    <div class="grid grid-cols-2 gap-2 text-xs text-slate-500">
                        <div class="flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            {{ $exam->duration_minutes }} menit
                        </div>
                        <div class="flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            {{ $exam->questions_count }} soal
                        </div>
                        <div class="flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                            </svg>
                            {{ $exam->passcodes_count }} passcode
                        </div>
                        <div class="flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857"/>
                            </svg>
                            {{ $exam->participants_count }} peserta
                        </div>
                    </div>
                </div>

                {{-- Footer card --}}
                <div class="px-5 py-3 border-t border-slate-100 flex items-center gap-2 bg-slate-50/50">
                    <a href="{{ route('admin.exams.show', $exam) }}"
                       class="flex-1 text-center py-1.5 rounded-lg text-xs font-medium text-slate-600 hover:bg-slate-100 transition-colors">
                        Detail
                    </a>
                    @if($exam->status === 'active')
                        <a href="{{ route('admin.monitor.index', $exam) }}"
                           class="flex-1 text-center py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-medium hover:bg-emerald-500 transition-colors">
                            Monitor
                        </a>
                    @elseif($exam->status === 'draft')
                        <a href="{{ route('admin.exams.edit', $exam) }}"
                           class="flex-1 text-center py-1.5 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-medium hover:bg-indigo-100 transition-colors">
                            Edit
                        </a>
                    @elseif($exam->status === 'closed')
                        <a href="{{ route('admin.results.index', $exam) }}"
                           class="flex-1 text-center py-1.5 rounded-lg bg-violet-50 text-violet-700 text-xs font-medium hover:bg-violet-100 transition-colors">
                            Hasil
                        </a>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{ $exams->links() }}
@endif

@endsection
