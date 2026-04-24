<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class QuestionTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new QuestionDataSheet(),
            new QuestionGuideSheet(),
        ];
    }
}

/**
 * Sheet 1: Data soal (siap diisi)
 */
class QuestionDataSheet implements FromArray, WithHeadings, WithStyles, WithColumnWidths, WithTitle
{
    public function title(): string
    {
        return 'Data Soal';
    }

    public function headings(): array
    {
        return [
            'type',
            'question_text',
            'option_a',
            'option_b',
            'option_c',
            'option_d',
            'correct_option',
            'points',
            'essay_answer_key',
        ];
    }

    public function array(): array
    {
        return [
            // Contoh soal pilihan ganda
            [
                'multiple_choice',
                'Siapakah presiden pertama Republik Indonesia?',
                'Soekarno',
                'Hatta',
                'Soeharto',
                'Habibie',
                'a',
                1,
                '',
            ],
            // Contoh soal benar/salah
            [
                'true_false',
                'Ibu kota Indonesia saat ini adalah Jakarta.',
                'Benar',
                'Salah',
                '',
                '',
                'b',
                1,
                '',
            ],
            // Contoh soal uraian
            [
                'essay',
                'Jelaskan pengertian demokrasi Pancasila secara singkat!',
                '',
                '',
                '',
                '',
                '',
                5,
                'Demokrasi Pancasila adalah sistem demokrasi yang berdasarkan nilai-nilai Pancasila, mengutamakan musyawarah mufakat dan keadilan sosial.',
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 18,  // type
            'B' => 50,  // question_text
            'C' => 25,  // option_a
            'D' => 25,  // option_b
            'E' => 25,  // option_c
            'F' => 25,  // option_d
            'G' => 16,  // correct_option
            'H' => 8,   // points
            'I' => 45,  // essay_answer_key
        ];
    }

    public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): array
    {
        // Header row style
        $sheet->getRowDimension(1)->setRowHeight(22);
        $sheet->getStyle('A1:I1')->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size'  => 11,
            ],
            'fill' => [
                'fillType'   => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4F46E5'],
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical'   => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);

        // Row 2: multiple_choice example — light indigo
        $sheet->getStyle('A2:I2')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('EEF2FF');

        // Row 3: true_false example — light violet
        $sheet->getStyle('A3:I3')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('F5F3FF');

        // Row 4: essay example — light amber
        $sheet->getStyle('A4:I4')->getFill()
            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
            ->getStartColor()->setRGB('FFFBEB');

        // Border untuk semua data
        $sheet->getStyle('A1:I4')->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color'       => ['rgb' => 'E2E8F0'],
                ],
            ],
        ]);

        // Wrap text kolom question_text & essay_answer_key
        $sheet->getStyle('B2:B1000')->getAlignment()->setWrapText(true);
        $sheet->getStyle('I2:I1000')->getAlignment()->setWrapText(true);

        // Freeze baris header
        $sheet->freezePane('A2');

        return [];
    }
}

/**
 * Sheet 2: Panduan pengisian
 */
class QuestionGuideSheet implements FromArray, WithStyles, WithColumnWidths, WithTitle
{
    public function title(): string
    {
        return 'Panduan';
    }

    public function array(): array
    {
        return [
            ['PANDUAN PENGISIAN TEMPLATE SOAL'],
            [''],
            ['Kolom', 'Deskripsi', 'Nilai yang Valid', 'Wajib?'],
            ['type', 'Tipe soal', 'multiple_choice | true_false | essay', 'Ya'],
            ['question_text', 'Teks soal (pertanyaan)', 'Teks bebas', 'Ya'],
            ['option_a', 'Pilihan A', 'Teks bebas (untuk multiple_choice / true_false)', 'Kondisional'],
            ['option_b', 'Pilihan B', 'Teks bebas', 'Kondisional'],
            ['option_c', 'Pilihan C', 'Teks bebas (bisa kosong untuk true_false)', 'Opsional'],
            ['option_d', 'Pilihan D', 'Teks bebas (bisa kosong untuk true_false)', 'Opsional'],
            ['correct_option', 'Huruf jawaban benar', 'a | b | c | d', 'Kondisional'],
            ['points', 'Poin untuk soal ini', 'Angka 1–100 (default: 1)', 'Ya'],
            ['essay_answer_key', 'Kunci jawaban / panduan penilaian uraian', 'Teks bebas', 'Opsional'],
            [''],
            ['ATURAN PENTING', ''],
            ['1.', 'Jangan mengubah nama kolom pada baris pertama (header)'],
            ['2.', 'Kolom "type" harus berisi salah satu dari: multiple_choice, true_false, essay'],
            ['3.', 'Untuk soal multiple_choice: isi option_a s/d option_d dan correct_option (a/b/c/d)'],
            ['4.', 'Untuk soal true_false: isi option_a = "Benar", option_b = "Salah", correct_option = "a" atau "b"'],
            ['5.', 'Untuk soal essay: kosongkan option_a–option_d dan correct_option'],
            ['6.', 'Baris yang dikosongkan atau memiliki type tidak valid akan diabaikan secara otomatis'],
            ['7.', 'Maksimal ukuran file: 5MB | Format yang diterima: .xlsx, .xls, .csv'],
            [''],
            ['CONTOH CORRECT_OPTION', ''],
            ['correct_option = "a"', '→ Pilihan A yang benar'],
            ['correct_option = "b"', '→ Pilihan B yang benar'],
            ['correct_option = "c"', '→ Pilihan C yang benar'],
            ['correct_option = "d"', '→ Pilihan D yang benar'],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 22,
            'B' => 55,
            'C' => 50,
            'D' => 14,
        ];
    }

    public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): array
    {
        // Judul besar
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '4F46E5']],
        ]);
        $sheet->mergeCells('A1:D1');

        // Header tabel panduan (row 3)
        $sheet->getStyle('A3:D3')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType'   => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '6366F1'],
            ],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
        ]);

        // Kolom tabel panduan
        $sheet->getStyle('A4:D12')->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    'color'       => ['rgb' => 'E2E8F0'],
                ],
            ],
        ]);

        // Zebra stripes
        foreach ([4, 6, 8, 10, 12] as $row) {
            $sheet->getStyle("A{$row}:D{$row}")->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('F8FAFC');
        }

        // Judul "ATURAN PENTING"
        $sheet->getStyle('A14')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'DC2626']],
        ]);

        // Wrap text kolom B
        $sheet->getStyle('B3:B100')->getAlignment()->setWrapText(true);

        return [];
    }
}
