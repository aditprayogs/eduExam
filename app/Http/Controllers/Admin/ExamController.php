<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\GlobalSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExamController extends Controller
{
    /** Daftar ujian milik admin ini */
    public function index(Request $request)
    {
        $query = Exam::where('admin_id', Auth::id())
            ->withCount(['questions', 'participants', 'passcodes']);

        if ($request->filled('search')) {
            $query->where('title', 'like', "%{$request->search}%");
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $exams = $query->latest()->paginate(12)->withQueryString();

        return view('admin.exams.index', compact('exams'));
    }

    /** Form buat ujian */
    public function create()
    {
        $defaults = [
            'duration_minutes'    => GlobalSetting::get('duration_minutes_default', 60),
            'max_violation_score' => GlobalSetting::get('max_violation_score_default', 5),
            'passing_grade'       => GlobalSetting::get('passing_grade_default', 60),
        ];
        return view('admin.exams.create', compact('defaults'));
    }

    /** Simpan ujian baru */
    public function store(Request $request)
    {
        $validated = $this->validateExam($request);
        $validated['admin_id'] = Auth::id();
        $validated['status']   = 'draft';

        $exam = Exam::create($validated);

        return redirect()
            ->route('admin.questions.index', $exam)
            ->with('success', "Ujian '{$exam->title}' berhasil dibuat. Tambahkan soal sekarang.");
    }

    /** Detail ujian */
    public function show(Exam $exam)
    {
        $this->authorizeExam($exam);
        $exam->loadCount(['questions', 'passcodes', 'participants']);

        $stats = [
            'questions'  => $exam->questions_count,
            'passcodes'  => $exam->passcodes_count,
            'total'      => $exam->participants_count,
            'waiting'    => $exam->participants()->where('status', 'waiting')->count(),
            'ongoing'    => $exam->participants()->where('status', 'ongoing')->count(),
            'completed'  => $exam->participants()->where('status', 'completed')->count(),
            'blocked'    => $exam->participants()->where('status', 'blocked')->count(),
            'avg_score'  => $exam->participants()->whereNotNull('score')->avg('score'),
        ];

        return view('admin.exams.show', compact('exam', 'stats'));
    }

    /** Form edit ujian */
    public function edit(Exam $exam)
    {
        $this->authorizeExam($exam);
        $this->preventEditActiveExam($exam);
        return view('admin.exams.edit', compact('exam'));
    }

    /** Update ujian */
    public function update(Request $request, Exam $exam)
    {
        $this->authorizeExam($exam);
        $this->preventEditActiveExam($exam);

        $validated = $this->validateExam($request, $exam->id);
        $exam->update($validated);

        return redirect()
            ->route('admin.exams.show', $exam)
            ->with('success', 'Ujian berhasil diperbarui.');
    }

    /** Hapus ujian */
    public function destroy(Exam $exam)
    {
        $this->authorizeExam($exam);

        if ($exam->status === 'active') {
            return back()->with('error', 'Ujian aktif tidak bisa dihapus. Tutup ujian terlebih dahulu.');
        }

        $title = $exam->title;
        $exam->delete();

        return redirect()
            ->route('admin.exams.index')
            ->with('success', "Ujian '{$title}' berhasil dihapus.");
    }

    /** Ubah status ujian: draft → active → closed */
    public function changeStatus(Request $request, Exam $exam)
    {
        $this->authorizeExam($exam);

        $validated = $request->validate([
            'status' => ['required', 'in:draft,active,closed'],
        ]);

        // Validasi sebelum aktifkan
        if ($validated['status'] === 'active') {
            $questionCount = $exam->questions()->count();
            // Ujian harus punya soal
            if ($questionCount === 0) {
                return back()->with('error', 'Ujian harus memiliki minimal 1 soal sebelum diaktifkan.');
            }
            // Ujian harus punya passcode aktif (1 per ujian)
            $hasPascode = $exam->passcode()->where('is_active', true)->exists();
            if (!$hasPascode) {
                // Auto-generate passcode jika belum ada
                \App\Models\Passcode::generateForExam($exam->id);
            }
        }

        $exam->update(['status' => $validated['status']]);

        $labels = ['draft' => 'Draft', 'active' => 'Aktif', 'closed' => 'Ditutup'];
        return back()->with('success', "Status ujian diubah ke: {$labels[$validated['status']]}.");
    }

    // ── Private helpers ───────────────────────────────────────────────────

    private function validateExam(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'title'               => ['required', 'string', 'max:255'],
            'description'         => ['nullable', 'string', 'max:2000'],
            'duration_minutes'    => ['required', 'integer', 'min:5', 'max:480'],
            'max_violation_score' => ['required', 'integer', 'min:1', 'max:50'],
            'question_count'      => ['nullable', 'integer', 'min:1'],
            'shuffle_questions'   => ['boolean'],
            'shuffle_choices'     => ['boolean'],
            'passing_grade'       => ['required', 'integer', 'min:1', 'max:100'],
            'starts_at'           => ['nullable', 'date'],
            'ends_at'             => ['nullable', 'date', 'after:starts_at'],
        ], [
            'title.required'            => 'Judul ujian wajib diisi.',
            'duration_minutes.required' => 'Durasi wajib diisi.',
            'duration_minutes.min'      => 'Durasi minimal 5 menit.',
            'passing_grade.required'    => 'Nilai kelulusan wajib diisi.',
            'ends_at.after'             => 'Waktu selesai harus setelah waktu mulai.',
        ]);
    }

    private function authorizeExam(Exam $exam): void
    {
        if ($exam->admin_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki akses ke ujian ini.');
        }
    }

    private function preventEditActiveExam(Exam $exam): void
    {
        if ($exam->status === 'active') {
            abort(403, 'Ujian yang sedang aktif tidak bisa diedit.');
        }
    }
}