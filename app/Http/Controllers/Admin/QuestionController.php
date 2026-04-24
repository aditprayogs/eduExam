<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class QuestionController extends Controller
{
    /** Daftar soal ujian */
    public function index(Exam $exam)
    {
        $this->authorizeExam($exam);
        $questions = $exam->questions()->with('options')->orderBy('order')->paginate(20);
        return view('admin.questions.index', compact('exam', 'questions'));
    }

    /** Form tambah soal */
    public function create(Exam $exam)
    {
        $this->authorizeExam($exam);
        return view('admin.questions.create', compact('exam'));
    }

    /** Simpan soal baru */
    public function store(Request $request, Exam $exam)
    {
        $this->authorizeExam($exam);
        $validated = $this->validateQuestion($request);

        DB::transaction(function () use ($validated, $exam, $request) {
            // Urutan soal berikutnya
            $order = $exam->questions()->max('order') + 1;

            $question = $exam->questions()->create([
                'type'              => $validated['type'],
                'question_text'     => $validated['question_text'],
                'points'            => $validated['points'],
                'order'             => $order,
                'essay_answer_key'  => $validated['essay_answer_key'] ?? null,
            ]);

            // Handle upload gambar soal
            if ($request->hasFile('image')) {
                $path = $request->file('image')->store('questions', 'public');
                $question->update(['image_path' => $path]);
            }

            // Simpan pilihan jawaban (multiple_choice / true_false)
            if (in_array($validated['type'], ['multiple_choice', 'true_false'])) {
                $this->saveOptions($question, $request);
            }
        });

        if ($request->input('action') === 'save_and_add') {
            return redirect()
                ->route('admin.questions.create', $exam)
                ->with('success', 'Soal berhasil disimpan. Tambahkan soal berikutnya.');
        }

        return redirect()
            ->route('admin.questions.index', $exam)
            ->with('success', 'Soal berhasil ditambahkan.');
    }

    /** Form edit soal */
    public function edit(Exam $exam, Question $question)
    {
        $this->authorizeExam($exam);
        $question->load('options');
        return view('admin.questions.edit', compact('exam', 'question'));
    }

    /** Update soal */
    public function update(Request $request, Exam $exam, Question $question)
    {
        $this->authorizeExam($exam);
        $validated = $this->validateQuestion($request);

        DB::transaction(function () use ($validated, $question, $request) {
            $question->update([
                'type'             => $validated['type'],
                'question_text'    => $validated['question_text'],
                'points'           => $validated['points'],
                'essay_answer_key' => $validated['essay_answer_key'] ?? null,
            ]);

            if ($request->hasFile('image')) {
                // Hapus gambar lama
                if ($question->image_path) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($question->image_path);
                }
                $path = $request->file('image')->store('questions', 'public');
                $question->update(['image_path' => $path]);
            }

            if (in_array($validated['type'], ['multiple_choice', 'true_false'])) {
                $question->options()->delete();
                $this->saveOptions($question, $request);
            } else {
                $question->options()->delete();
            }
        });

        return redirect()
            ->route('admin.questions.index', $exam)
            ->with('success', 'Soal berhasil diperbarui.');
    }

    /** Hapus soal */
    public function destroy(Exam $exam, Question $question)
    {
        $this->authorizeExam($exam);

        if ($question->image_path) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($question->image_path);
        }

        $question->delete();

        // Reorder
        $exam->questions()->orderBy('order')->each(function ($q, $i) {
            $q->update(['order' => $i + 1]);
        });

        return back()->with('success', 'Soal berhasil dihapus.');
    }

    /** Import soal dari Excel/CSV */
    public function import(Request $request, Exam $exam)
    {
        $this->authorizeExam($exam);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'file.required' => 'File wajib dipilih.',
            'file.mimes'    => 'Format file harus xlsx, xls, atau csv.',
            'file.max'      => 'Ukuran file maksimal 5MB.',
        ]);

        try {
            $import = new \App\Imports\QuestionsImport($exam);
            Excel::import($import, $request->file('file'));

            $count = $import->getRowCount();
            return back()->with('success', "{$count} soal berhasil diimport.");
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal mengimport: ' . $e->getMessage());
        }
    }

    /** Download template Excel — di-generate secara dinamis */
    public function downloadTemplate()
    {
        return Excel::download(
            new \App\Exports\QuestionTemplateExport(),
            'template-soal.xlsx',
            \Maatwebsite\Excel\Excel::XLSX
        );
    }

    /** Reorder soal via drag & drop (AJAX) */
    public function reorder(Request $request, Exam $exam)
    {
        $this->authorizeExam($exam);

        $request->validate([
            'order'   => ['required', 'array'],
            'order.*' => ['integer', 'exists:questions,id'],
        ]);

        foreach ($request->order as $index => $questionId) {
            Question::where('id', $questionId)
                ->where('exam_id', $exam->id)
                ->update(['order' => $index + 1]);
        }

        return response()->json(['success' => true]);
    }

    // ── Private helpers ───────────────────────────────────────────────────

    private function validateQuestion(Request $request): array
    {
        return $request->validate([
            'type'             => ['required', 'in:multiple_choice,true_false,essay'],
            'question_text'    => ['required', 'string', 'max:5000'],
            'points'           => ['required', 'integer', 'min:1', 'max:100'],
            'image'            => ['nullable', 'image', 'max:2048'],
            'essay_answer_key' => ['nullable', 'string', 'max:5000'],
            // Opsi pilihan ganda
            'options'          => ['required_if:type,multiple_choice,true_false', 'array'],
            'options.*'        => ['required_if:type,multiple_choice,true_false', 'string', 'max:500'],
            'correct_option'   => ['required_if:type,multiple_choice,true_false', 'integer'],
        ], [
            'type.required'          => 'Tipe soal wajib dipilih.',
            'question_text.required' => 'Teks soal wajib diisi.',
            'points.required'        => 'Poin wajib diisi.',
            'options.required_if'    => 'Pilihan jawaban wajib diisi.',
            'correct_option.required_if' => 'Jawaban benar wajib dipilih.',
        ]);
    }

    private function saveOptions(Question $question, Request $request): void
    {
        $options        = $request->input('options', []);
        $correctIndex   = (int) $request->input('correct_option', 0);

        foreach ($options as $i => $optionText) {
            if (empty(trim($optionText))) continue;

            QuestionOption::create([
                'question_id' => $question->id,
                'option_text' => $optionText,
                'is_correct'  => ($i === $correctIndex),
                'order'       => $i + 1,
            ]);
        }
    }

    private function authorizeExam(Exam $exam): void
    {
        if ($exam->admin_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki akses ke ujian ini.');
        }
    }
}