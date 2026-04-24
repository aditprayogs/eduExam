@extends('layouts.app')

@section('title', 'Tambah Soal — ' . $exam->title)
@section('page-title', 'Tambah Soal')

@section('breadcrumb')
    <a href="{{ route('admin.questions.index', $exam) }}" class="hover:text-slate-600">Soal</a>
    <span class="mx-1">/</span>
    <span class="text-slate-600">Tambah</span>
@endsection

@section('content')
<div class="max-w-3xl">
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden"
         x-data="{ type: '{{ old('type', 'multiple_choice') }}', optionCount: {{ max(count(old('options', [])), 4) }} }">

        <div class="px-6 py-5 border-b border-slate-100">
            <p class="text-xs text-slate-400">Ujian: <span class="font-medium text-slate-700">{{ $exam->title }}</span></p>
        </div>

        <form method="POST" action="{{ route('admin.questions.store', $exam) }}"
              enctype="multipart/form-data" class="p-6 space-y-5">
            @csrf

            {{-- Tipe Soal --}}
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-2">Tipe Soal <span class="text-red-500">*</span></label>
                <div class="flex gap-3">
                    @foreach(['multiple_choice' => 'Pilihan Ganda', 'true_false' => 'Benar/Salah', 'essay' => 'Uraian'] as $val => $label)
                        <label class="flex items-center gap-2 px-4 py-2 rounded-xl border cursor-pointer transition-all
                                      hover:border-indigo-300 hover:bg-indigo-50"
                               :class="type === '{{ $val }}' ? 'border-indigo-500 bg-indigo-50 ring-2 ring-indigo-500/20' : 'border-slate-200'">
                            <input type="radio" name="type" value="{{ $val }}"
                                   x-model="type"
                                   {{ old('type', 'multiple_choice') === $val ? 'checked' : '' }}
                                   class="w-4 h-4 text-indigo-600">
                            <span class="text-sm font-medium text-slate-700">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @error('type') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            {{-- Teks Soal --}}
            <div>
                <label for="question_text" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Teks Soal <span class="text-red-500">*</span>
                </label>
                <textarea id="question_text" name="question_text" rows="5"
                          placeholder="Tulis teks soal di sini..."
                          class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-y
                                 @error('question_text') border-red-400 @enderror">{{ old('question_text') }}</textarea>
                @error('question_text') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            {{-- Gambar (opsional) --}}
            <div>
                <label for="image" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Gambar Soal <span class="text-xs text-slate-400">(opsional, maks. 2MB)</span>
                </label>
                <input type="file" id="image" name="image" accept="image/*"
                       class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-indigo-50 file:text-indigo-700 file:text-sm file:font-medium hover:file:bg-indigo-100 file:cursor-pointer">
                @error('image') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            {{-- Poin --}}
            <div class="w-40">
                <label for="points" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Poin <span class="text-red-500">*</span>
                </label>
                <input type="number" id="points" name="points"
                       value="{{ old('points', 1) }}" min="1" max="100"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500
                              @error('points') border-red-400 @enderror">
                @error('points') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            {{-- Pilihan jawaban (muncul jika bukan essay) --}}
            <div x-show="type !== 'essay'" x-cloak>
                <label class="block text-sm font-medium text-slate-700 mb-2">
                    Pilihan Jawaban <span class="text-red-500">*</span>
                    <span class="text-xs text-slate-400 font-normal ml-1">(beri tanda ✓ pada jawaban benar)</span>
                </label>

                {{-- Pilihan ganda --}}
                <div x-show="type === 'multiple_choice'" class="space-y-2">
                    <template x-for="i in optionCount" :key="i">
                        <div class="flex items-center gap-3">
                            <input type="radio" name="correct_option" :value="i - 1"
                                   {{ old('correct_option') !== null ? (old('correct_option') == ($i - 1) ? 'checked' : '') : '' }}
                                   class="w-4 h-4 text-indigo-600 border-slate-300 focus:ring-indigo-500 shrink-0">
                            <input type="text" :name="`options[]`"
                                   :placeholder="`Pilihan ${i}`"
                                   :value="'{{ collect(old('options', []))->get(0, '') }}'.split(',')[i-1] ?? ''"
                                   class="flex-1 px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </template>
                    <button type="button" @click="if(optionCount < 6) optionCount++"
                            class="text-xs text-indigo-600 hover:underline mt-1">
                        + Tambah pilihan
                    </button>
                </div>

                {{-- Benar/Salah --}}
                <div x-show="type === 'true_false'" class="space-y-2">
                    <div class="flex items-center gap-3">
                        <input type="radio" name="correct_option" value="0"
                               {{ old('correct_option') === '0' ? 'checked' : '' }}
                               class="w-4 h-4 text-indigo-600">
                        <input type="text" name="options[]" value="{{ old('options.0', 'Benar') }}" readonly
                               class="flex-1 px-4 py-2.5 rounded-xl border border-slate-200 text-sm bg-slate-50">
                    </div>
                    <div class="flex items-center gap-3">
                        <input type="radio" name="correct_option" value="1"
                               {{ old('correct_option') === '1' ? 'checked' : '' }}
                               class="w-4 h-4 text-indigo-600">
                        <input type="text" name="options[]" value="{{ old('options.1', 'Salah') }}" readonly
                               class="flex-1 px-4 py-2.5 rounded-xl border border-slate-200 text-sm bg-slate-50">
                    </div>
                </div>
            </div>

            {{-- Kunci jawaban essay --}}
            <div x-show="type === 'essay'" x-cloak>
                <label for="essay_answer_key" class="block text-sm font-medium text-slate-700 mb-1.5">
                    Kunci Jawaban / Pedoman Penilaian
                    <span class="text-xs text-slate-400 font-normal">(opsional, hanya untuk referensi admin)</span>
                </label>
                <textarea id="essay_answer_key" name="essay_answer_key" rows="4"
                          placeholder="Tulis kunci jawaban atau pedoman penilaian..."
                          class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-y">{{ old('essay_answer_key') }}</textarea>
            </div>

            {{-- Actions --}}
            <div class="flex flex-wrap items-center gap-3 pt-2 border-t border-slate-100">
                <button type="submit" name="action" value="save"
                        class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold transition-colors shadow-sm">
                    Simpan Soal
                </button>
                <button type="submit" name="action" value="save_and_add"
                        class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-semibold transition-colors shadow-sm">
                    Simpan & Tambah Lagi
                </button>
                <a href="{{ route('admin.questions.index', $exam) }}"
                   class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-600 text-sm hover:bg-slate-50 transition-colors">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>
@endsection
