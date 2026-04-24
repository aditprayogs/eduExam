@extends('layouts.app')

@section('title', 'Daftar Soal — ' . $exam->title)
@section('page-title', 'Soal Ujian')

@section('breadcrumb')
    <a href="{{ route('admin.exams.index') }}" class="hover:text-slate-600">Ujian</a>
    <span class="mx-1">/</span>
    <a href="{{ route('admin.exams.show', $exam) }}" class="hover:text-slate-600">{{ Str::limit($exam->title, 30) }}</a>
    <span class="mx-1">/</span>
    <span class="text-slate-600">Soal</span>
@endsection

@section('topbar-actions')
    <a href="{{ route('admin.questions.create', $exam) }}"
       class="flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold transition-colors shadow-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
        </svg>
        Tambah Soal
    </a>
@endsection

@section('content')

{{-- Info bar --}}
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <div class="flex items-center gap-4 text-sm text-slate-500">
        <span class="font-medium text-slate-900">{{ $exam->title }}</span>
        <span>{{ $questions->total() }} soal</span>
        @if($exam->question_count)
            <span class="text-amber-600">Ditampilkan ke peserta: {{ $exam->question_count }}</span>
        @endif
    </div>

    {{-- Import --}}
    <div x-data="{ open: false }" class="relative">
        <button @click="open = !open"
                class="flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-200 text-slate-600 text-sm hover:bg-slate-50 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
            </svg>
            Import Excel
        </button>
        <div x-show="open" x-cloak @click.outside="open = false"
             class="absolute right-0 top-full mt-2 w-72 bg-white border border-slate-200 rounded-xl shadow-xl p-4 z-10">
            <form method="POST" action="{{ route('admin.questions.import', $exam) }}" enctype="multipart/form-data">
                @csrf
                <p class="text-xs font-semibold text-slate-700 mb-3">Import Soal dari Excel/CSV</p>
                <input type="file" name="file" accept=".xlsx,.xls,.csv" required
                       class="w-full text-xs text-slate-600 mb-3 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 file:text-xs file:font-medium">
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 py-2 rounded-lg bg-indigo-600 text-white text-xs font-medium hover:bg-indigo-500 transition-colors">Import</button>
                    <a href="{{ route('admin.questions.template', $exam) }}"
                       class="flex-1 py-2 rounded-lg border border-slate-200 text-slate-600 text-xs text-center hover:bg-slate-50 transition-colors">
                        Download Template
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Daftar soal --}}
@if($questions->isEmpty())
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-12 text-center">
        <div class="w-16 h-16 rounded-full bg-slate-100 flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <p class="text-slate-500 font-medium">Belum ada soal</p>
        <p class="text-slate-400 text-sm mt-1 mb-4">Tambahkan soal satu per satu atau import dari Excel.</p>
        <a href="{{ route('admin.questions.create', $exam) }}"
           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-500 transition-colors">
            Tambah Soal Pertama
        </a>
    </div>
@else
    <div class="space-y-3 mb-4">
        @foreach($questions as $i => $question)
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm hover:shadow-md transition-shadow overflow-hidden">
                <div class="flex items-start gap-4 p-5">
                    {{-- Nomor & drag --}}
                    <div class="flex flex-col items-center gap-1 shrink-0">
                        <span class="w-8 h-8 rounded-lg bg-slate-100 flex items-center justify-center text-sm font-bold text-slate-600">
                            {{ $question->order }}
                        </span>
                    </div>

                    {{-- Konten soal --}}
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-1.5">
                            <span class="text-xs font-medium px-2 py-0.5 rounded-full
                                {{ $question->type === 'multiple_choice' ? 'bg-blue-100 text-blue-700'   : '' }}
                                {{ $question->type === 'true_false'      ? 'bg-violet-100 text-violet-700' : '' }}
                                {{ $question->type === 'essay'           ? 'bg-amber-100 text-amber-700'  : '' }}">
                                {{ match($question->type) {
                                    'multiple_choice' => 'Pilihan Ganda',
                                    'true_false'      => 'Benar/Salah',
                                    'essay'           => 'Uraian',
                                    default           => $question->type,
                                } }}
                            </span>
                            <span class="text-xs text-slate-400">{{ $question->points }} poin</span>
                            @if($question->image_path)
                                <span class="text-xs text-slate-400">📷 Gambar</span>
                            @endif
                        </div>

                        <p class="text-sm text-slate-800 leading-relaxed line-clamp-2">
                            {{ $question->question_text }}
                        </p>

                        @if($question->options->isNotEmpty())
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach($question->options as $opt)
                                    <span class="text-xs px-2 py-0.5 rounded-full border
                                                 {{ $opt->is_correct ? 'bg-emerald-50 border-emerald-300 text-emerald-700 font-semibold' : 'bg-slate-50 border-slate-200 text-slate-500' }}">
                                        {{ Str::limit($opt->option_text, 40) }}
                                        @if($opt->is_correct) ✓ @endif
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Actions --}}
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('admin.questions.edit', [$exam, $question]) }}"
                           class="p-2 rounded-lg text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                        </a>
                        <form method="POST" action="{{ route('admin.questions.destroy', [$exam, $question]) }}"
                              onsubmit="return confirm('Hapus soal ini?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="p-2 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{ $questions->links() }}
@endif

@endsection
