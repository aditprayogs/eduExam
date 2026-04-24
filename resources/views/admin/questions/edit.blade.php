@extends('layouts.app')

@section('title', 'Edit Soal — ' . $exam->title)
@section('page-title', 'Edit Soal')

@section('breadcrumb')
    <a href="{{ route('admin.questions.index', $exam) }}" class="hover:text-slate-600">Soal</a>
    <span class="mx-1">/</span>
    <span class="text-slate-600">Edit</span>
@endsection

@section('content')
<div class="max-w-3xl">
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden"
         x-data="{ type: '{{ old('type', $question->type) }}' }">

        <form method="POST" action="{{ route('admin.questions.update', [$exam, $question]) }}"
              enctype="multipart/form-data" class="p-6 space-y-5">
            @csrf
            @method('PUT')

            {{-- Tipe --}}
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-2">Tipe Soal</label>
                <div class="flex gap-3">
                    @foreach(['multiple_choice' => 'Pilihan Ganda', 'true_false' => 'Benar/Salah', 'essay' => 'Uraian'] as $val => $label)
                        <label class="flex items-center gap-2 px-4 py-2 rounded-xl border cursor-pointer transition-all"
                               :class="type === '{{ $val }}' ? 'border-indigo-500 bg-indigo-50 ring-2 ring-indigo-500/20' : 'border-slate-200 hover:border-indigo-300'">
                            <input type="radio" name="type" value="{{ $val }}"
                                   x-model="type"
                                   {{ old('type', $question->type) === $val ? 'checked' : '' }}
                                   class="w-4 h-4 text-indigo-600">
                            <span class="text-sm font-medium text-slate-700">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Teks soal --}}
            <div>
                <label for="question_text" class="block text-sm font-medium text-slate-700 mb-1.5">Teks Soal <span class="text-red-500">*</span></label>
                <textarea id="question_text" name="question_text" rows="5"
                          class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-y
                                 @error('question_text') border-red-400 @enderror">{{ old('question_text', $question->question_text) }}</textarea>
                @error('question_text') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>

            {{-- Gambar --}}
            <div>
                <label for="image" class="block text-sm font-medium text-slate-700 mb-1.5">Gambar Soal</label>
                @if($question->image_path)
                    <div class="mb-2 flex items-center gap-3">
                        <img src="{{ Storage::url($question->image_path) }}" alt="Gambar soal" class="h-20 w-auto rounded-lg border border-slate-200">
                        <p class="text-xs text-slate-500">Gambar saat ini. Upload baru untuk mengganti.</p>
                    </div>
                @endif
                <input type="file" id="image" name="image" accept="image/*"
                       class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-indigo-50 file:text-indigo-700 file:text-sm file:font-medium hover:file:bg-indigo-100 file:cursor-pointer">
            </div>

            {{-- Poin --}}
            <div class="w-40">
                <label for="points" class="block text-sm font-medium text-slate-700 mb-1.5">Poin <span class="text-red-500">*</span></label>
                <input type="number" id="points" name="points"
                       value="{{ old('points', $question->points) }}" min="1" max="100"
                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            {{-- Pilihan jawaban --}}
            <div x-show="type !== 'essay'" x-cloak>
                <label class="block text-sm font-medium text-slate-700 mb-2">Pilihan Jawaban</label>
                <p class="text-xs text-amber-600 mb-3">⚠️ Semua pilihan akan diganti dengan data baru di bawah ini.</p>

                <div x-show="type === 'multiple_choice'" class="space-y-2">
                    @foreach(range(0, 5) as $i)
                        <div class="flex items-center gap-3">
                            <input type="radio" name="correct_option" value="{{ $i }}"
                                   {{ old('correct_option') == $i || (old('correct_option') === null && $question->options->where('is_correct', true)->first() && $question->options->values()->get($i)?->is_correct) ? 'checked' : '' }}
                                   class="w-4 h-4 text-indigo-600 border-slate-300 shrink-0">
                            <input type="text" name="options[]"
                                   value="{{ old("options.$i", $question->options->values()->get($i)?->option_text) }}"
                                   placeholder="Pilihan {{ $i + 1 }}"
                                   class="flex-1 px-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                    @endforeach
                </div>

                <div x-show="type === 'true_false'" class="space-y-2">
                    @foreach(['Benar', 'Salah'] as $j => $optText)
                        <div class="flex items-center gap-3">
                            <input type="radio" name="correct_option" value="{{ $j }}"
                                   {{ (old('correct_option') == $j || ($question->options->values()->get($j)?->is_correct)) ? 'checked' : '' }}
                                   class="w-4 h-4 text-indigo-600">
                            <input type="text" name="options[]" value="{{ $optText }}" readonly
                                   class="flex-1 px-4 py-2.5 rounded-xl border border-slate-200 text-sm bg-slate-50">
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Essay key --}}
            <div x-show="type === 'essay'" x-cloak>
                <label for="essay_answer_key" class="block text-sm font-medium text-slate-700 mb-1.5">Kunci Jawaban</label>
                <textarea id="essay_answer_key" name="essay_answer_key" rows="4"
                          class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-y">{{ old('essay_answer_key', $question->essay_answer_key) }}</textarea>
            </div>

            <div class="flex items-center gap-3 pt-2 border-t border-slate-100">
                <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold transition-colors shadow-sm">
                    Simpan Perubahan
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
