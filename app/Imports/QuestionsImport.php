<?php

namespace App\Imports;

use App\Models\Exam;
use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

/**
 * Format Excel/CSV yang diharapkan (dengan heading row):
 *
 * | type            | question_text | option_a | option_b | option_c | option_d | correct_option | points | essay_answer_key |
 * |-----------------|---------------|----------|----------|----------|----------|----------------|--------|------------------|
 * | multiple_choice | Soal 1...     | A        | B        | C        | D        | a              | 1      |                  |
 * | true_false      | Soal 2...     | Benar    | Salah    |          |          | a              | 1      |                  |
 * | essay           | Soal 3...     |          |          |          |          |                | 5      | Kunci jawaban... |
 */
class QuestionsImport implements ToCollection, WithHeadingRow, WithValidation
{
    private Exam $exam;
    private int $rowCount = 0;

    public function __construct(Exam $exam)
    {
        $this->exam = $exam;
    }

    public function collection(Collection $rows): void
    {
        $order = $this->exam->questions()->max('order') + 1;

        DB::transaction(function () use ($rows, &$order) {
            foreach ($rows as $row) {
                $type = strtolower(trim($row['type'] ?? ''));

                if (!in_array($type, ['multiple_choice', 'true_false', 'essay'])) continue;
                if (empty(trim($row['question_text'] ?? ''))) continue;

                $question = Question::create([
                    'exam_id'          => $this->exam->id,
                    'type'             => $type,
                    'question_text'    => trim($row['question_text']),
                    'points'           => max(1, (int) ($row['points'] ?? 1)),
                    'order'            => $order++,
                    'essay_answer_key' => $type === 'essay' ? ($row['essay_answer_key'] ?? null) : null,
                ]);

                // Simpan pilihan jawaban
                if (in_array($type, ['multiple_choice', 'true_false'])) {
                    $optionKeys    = ['a' => 'option_a', 'b' => 'option_b', 'c' => 'option_c', 'd' => 'option_d'];
                    $correctLetter = strtolower(trim($row['correct_option'] ?? 'a'));
                    $i             = 1;

                    foreach ($optionKeys as $letter => $colName) {
                        $text = trim($row[$colName] ?? '');
                        if (empty($text)) continue;

                        QuestionOption::create([
                            'question_id' => $question->id,
                            'option_text' => $text,
                            'is_correct'  => ($letter === $correctLetter),
                            'order'       => $i++,
                        ]);
                    }
                }

                $this->rowCount++;
            }
        });
    }

    public function rules(): array
    {
        return [
            'type'          => 'required|in:multiple_choice,true_false,essay',
            'question_text' => 'required|string',
        ];
    }

    public function getRowCount(): int
    {
        return $this->rowCount;
    }
}