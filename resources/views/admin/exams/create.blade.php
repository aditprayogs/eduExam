@extends('layouts.app')

@section('title', 'Buat Ujian Baru')
@section('page-title', 'Buat Ujian Baru')

@section('breadcrumb')
    <a href="{{ route('admin.exams.index') }}" class="hover:text-slate-600 transition-colors">Ujian</a>
    <span class="mx-1">/</span>
    <span class="text-slate-600">Buat Baru</span>
@endsection

@section('content')
<div class="max-w-3xl">
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">

        <div class="px-6 py-5 border-b border-slate-100">
            <h2 class="font-semibold text-slate-900">Informasi Ujian</h2>
            <p class="text-xs text-slate-400 mt-0.5">Isi detail ujian. Soal dan passcode dapat ditambahkan setelah ujian dibuat.</p>
        </div>

        <form method="POST" action="{{ route('admin.exams.store') }}" class="p-6 space-y-5">
            @csrf

            {{-- Judul --}}
            <div>
                <label for="title" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Judul Ujian <span class="text-red-500">*</span>
                </label>
                <input type="text" id="title" name="title" value="{{ old('title') }}"
                       placeholder="contoh: Ujian Tengah Semester Matematika"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500
                              @error('title') border-red-400 @enderror">
                @error('title') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            {{-- Deskripsi --}}
            <div>
                <label for="description" class="block text-sm font-medium text-slate-700 mb-1.5">Deskripsi</label>
                <textarea id="description" name="description" rows="3"
                          placeholder="Deskripsi opsional tentang ujian ini..."
                          class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none">{{ old('description') }}</textarea>
                @error('description') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            {{-- Grid pengaturan --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="duration_minutes" class="block text-sm font-medium text-slate-700 mb-1.5">
                        Durasi <span class="text-xs text-slate-400">(menit)</span> <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="duration_minutes" name="duration_minutes"
                           value="{{ old('duration_minutes', $defaults['duration_minutes']) }}"
                           min="5" max="480"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500
                                  @error('duration_minutes') border-red-400 @enderror">
                    @error('duration_minutes') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="passing_grade" class="block text-sm font-medium text-slate-700 mb-1.5">
                        Nilai KKM <span class="text-xs text-slate-400">(%)</span> <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="passing_grade" name="passing_grade"
                           value="{{ old('passing_grade', $defaults['passing_grade']) }}"
                           min="1" max="100"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500
                                  @error('passing_grade') border-red-400 @enderror">
                    @error('passing_grade') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="max_violation_score" class="block text-sm font-medium text-slate-700 mb-1.5">
                        Maks. Pelanggaran <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="max_violation_score" name="max_violation_score"
                           value="{{ old('max_violation_score', $defaults['max_violation_score']) }}"
                           min="1" max="50"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500
                                  @error('max_violation_score') border-red-400 @enderror">
                    @error('max_violation_score') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Jumlah soal (opsional) --}}
            <div>
                <label for="question_count" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Jumlah Soal yang Ditampilkan
                    <span class="text-xs text-slate-400">(kosongkan = tampilkan semua)</span>
                </label>
                <input type="number" id="question_count" name="question_count"
                       value="{{ old('question_count') }}" min="1"
                       placeholder="kosongkan untuk menampilkan semua soal"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500
                              @error('question_count') border-red-400 @enderror">
                @error('question_count') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            {{-- Acak --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <label class="flex items-center gap-3 p-4 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition-colors">
                    <input type="checkbox" name="shuffle_questions" value="1"
                           {{ old('shuffle_questions') ? 'checked' : '' }}
                           class="w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                    <div>
                        <p class="text-sm font-medium text-slate-700">Acak Urutan Soal</p>
                        <p class="text-xs text-slate-400">Setiap peserta mendapat urutan soal berbeda</p>
                    </div>
                </label>
                <label class="flex items-center gap-3 p-4 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition-colors">
                    <input type="checkbox" name="shuffle_choices" value="1"
                           {{ old('shuffle_choices') ? 'checked' : '' }}
                           class="w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                    <div>
                        <p class="text-sm font-medium text-slate-700">Acak Pilihan Jawaban</p>
                        <p class="text-xs text-slate-400">Urutan pilihan ganda diacak untuk setiap peserta</p>
                    </div>
                </label>
            </div>

            {{-- Waktu (opsional) --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="starts_at" class="block text-sm font-medium text-slate-700 mb-1.5">
                        Waktu Mulai <span class="text-xs text-slate-400">(opsional)</span>
                    </label>
                    <input type="datetime-local" id="starts_at" name="starts_at"
                           value="{{ old('starts_at') }}"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500
                                  @error('starts_at') border-red-400 @enderror">
                    @error('starts_at') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="ends_at" class="block text-sm font-medium text-slate-700 mb-1.5">
                        Waktu Selesai <span class="text-xs text-slate-400">(opsional)</span>
                    </label>
                    <input type="datetime-local" id="ends_at" name="ends_at"
                           value="{{ old('ends_at') }}"
                           class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500
                                  @error('ends_at') border-red-400 @enderror">
                    @error('ends_at') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex items-center gap-3 pt-2 border-t border-slate-100">
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold transition-colors shadow-sm">
                    Buat & Lanjut ke Soal →
                </button>
                <a href="{{ route('admin.exams.index') }}"
                   class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-sm hover:bg-slate-50 transition-colors">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
