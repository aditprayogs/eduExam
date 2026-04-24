@extends('layouts.app')

@section('title', 'Edit Ujian — ' . $exam->title)
@section('page-title', 'Edit Ujian')

@section('breadcrumb')
    <a href="{{ route('admin.exams.index') }}" class="hover:text-slate-600">Ujian</a>
    <span class="mx-1">/</span>
    <a href="{{ route('admin.exams.show', $exam) }}" class="hover:text-slate-600">{{ Str::limit($exam->title, 30) }}</a>
    <span class="mx-1">/</span>
    <span class="text-slate-600">Edit</span>
@endsection

@section('content')
<div class="max-w-3xl">
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100">
            <h2 class="font-semibold text-slate-900">Edit Informasi Ujian</h2>
        </div>

        <form method="POST" action="{{ route('admin.exams.update', $exam) }}" class="p-6 space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="title" class="block text-sm font-medium text-slate-700 mb-1.5">Judul Ujian <span class="text-red-500">*</span></label>
                <input type="text" id="title" name="title" value="{{ old('title', $exam->title) }}"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500
                              @error('title') border-red-400 @enderror">
                @error('title') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi</label>
                <textarea id="description" name="description" rows="3"
                          class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none">{{ old('description', $exam->description) }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="duration_minutes" class="block text-sm font-medium text-slate-700 mb-1.5">Durasi (menit) <span class="text-red-500">*</span></label>
                    <input type="number" id="duration_minutes" name="duration_minutes"
                           value="{{ old('duration_minutes', $exam->duration_minutes) }}" min="5" max="480"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500
                                  @error('duration_minutes') border-red-400 @enderror">
                    @error('duration_minutes') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="passing_grade" class="block text-sm font-medium text-slate-700 mb-1.5">Nilai KKM (%) <span class="text-red-500">*</span></label>
                    <input type="number" id="passing_grade" name="passing_grade"
                           value="{{ old('passing_grade', $exam->passing_grade) }}" min="1" max="100"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500
                                  @error('passing_grade') border-red-400 @enderror">
                    @error('passing_grade') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="max_violation_score" class="block text-sm font-medium text-slate-700 mb-1.5">Maks. Pelanggaran <span class="text-red-500">*</span></label>
                    <input type="number" id="max_violation_score" name="max_violation_score"
                           value="{{ old('max_violation_score', $exam->max_violation_score) }}" min="1" max="50"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500
                                  @error('max_violation_score') border-red-400 @enderror">
                    @error('max_violation_score') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="question_count" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Jumlah Soal yang Ditampilkan <span class="text-xs text-slate-400">(kosongkan = semua)</span>
                </label>
                <input type="number" id="question_count" name="question_count"
                       value="{{ old('question_count', $exam->question_count) }}" min="1"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <label class="flex items-center gap-3 p-4 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition-colors">
                    <input type="checkbox" name="shuffle_questions" value="1"
                           {{ old('shuffle_questions', $exam->shuffle_questions) ? 'checked' : '' }}
                           class="w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                    <div>
                        <p class="text-sm font-medium text-slate-700">Acak Urutan Soal</p>
                    </div>
                </label>
                <label class="flex items-center gap-3 p-4 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition-colors">
                    <input type="checkbox" name="shuffle_choices" value="1"
                           {{ old('shuffle_choices', $exam->shuffle_choices) ? 'checked' : '' }}
                           class="w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                    <div>
                        <p class="text-sm font-medium text-slate-700">Acak Pilihan Jawaban</p>
                    </div>
                </label>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="starts_at" class="block text-sm font-medium text-slate-700 mb-1.5">Waktu Mulai</label>
                    <input type="datetime-local" id="starts_at" name="starts_at"
                           value="{{ old('starts_at', $exam->starts_at?->format('Y-m-d\TH:i')) }}"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label for="ends_at" class="block text-sm font-medium text-slate-700 mb-1.5">Waktu Selesai</label>
                    <input type="datetime-local" id="ends_at" name="ends_at"
                           value="{{ old('ends_at', $exam->ends_at?->format('Y-m-d\TH:i')) }}"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2 border-t border-slate-100">
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold transition-colors shadow-sm">
                    Simpan Perubahan
                </button>
                <a href="{{ route('admin.exams.show', $exam) }}"
                   class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-sm hover:bg-slate-50 transition-colors">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
