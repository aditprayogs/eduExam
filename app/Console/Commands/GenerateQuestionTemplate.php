<?php

namespace App\Console\Commands;

use App\Exports\QuestionTemplateExport;
use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;

class GenerateQuestionTemplate extends Command
{
    protected $signature   = 'template:questions';
    protected $description = 'Generate template Excel soal ke public/templates/template-soal.xlsx';

    public function handle(): int
    {
        $dest = public_path('templates/template-soal.xlsx');

        if (!is_dir(dirname($dest))) {
            mkdir(dirname($dest), 0755, true);
        }

        // Download langsung ke dalam response lalu save sebagai file
        $export     = new QuestionTemplateExport();
        $writer     = \Maatwebsite\Excel\Excel::XLSX;

        // Gunakan PHPSpreadsheet langsung
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        // Hapus sheet default
        $spreadsheet->removeSheetByIndex(0);

        // --- Sheet 1: Data Soal ---
        $dataSheet = new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Data Soal');
        $spreadsheet->addSheet($dataSheet);

        $headers = ['type', 'question_text', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'points', 'essay_answer_key'];
        foreach ($headers as $col => $header) {
            $dataSheet->setCellValueByColumnAndRow($col + 1, 1, $header);
        }

        // Contoh data
        $examples = [
            ['multiple_choice', 'Siapakah presiden pertama Republik Indonesia?', 'Soekarno', 'Hatta', 'Soeharto', 'Habibie', 'a', 1, ''],
            ['true_false',      'Jakarta adalah ibu kota Indonesia saat ini.',    'Benar', 'Salah', '', '', 'b', 1, ''],
            ['essay',           'Jelaskan pengertian demokrasi Pancasila!',        '', '', '', '', '', 5, 'Demokrasi yang berdasarkan nilai Pancasila...'],
        ];
        foreach ($examples as $rowIdx => $row) {
            foreach ($row as $colIdx => $val) {
                $dataSheet->setCellValueByColumnAndRow($colIdx + 1, $rowIdx + 2, $val);
            }
        }

        // Style header
        $headerStyle = [
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill'      => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '4F46E5']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
        ];
        $dataSheet->getStyle('A1:I1')->applyFromArray($headerStyle);

        // Row colors
        $dataSheet->getStyle('A2:I2')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('EEF2FF');
        $dataSheet->getStyle('A3:I3')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('F0FDF4');
        $dataSheet->getStyle('A4:I4')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('FFFBEB');

        // Column widths
        $widths = ['A' => 18, 'B' => 50, 'C' => 25, 'D' => 25, 'E' => 25, 'F' => 25, 'G' => 16, 'H' => 8, 'I' => 45];
        foreach ($widths as $col => $width) {
            $dataSheet->getColumnDimension($col)->setWidth($width);
        }

        // Border
        $dataSheet->getStyle('A1:I4')->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);

        // Bold header kolom B & I wrap
        $dataSheet->getStyle('B1:B1000')->getAlignment()->setWrapText(true);
        $dataSheet->getStyle('I1:I1000')->getAlignment()->setWrapText(true);
        $dataSheet->freezePane('A2');

        // --- Sheet 2: Panduan ---
        $guideSheet = new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($spreadsheet, 'Panduan');
        $spreadsheet->addSheet($guideSheet);

        $guide = [
            ['PANDUAN PENGISIAN TEMPLATE SOAL'],
            [''],
            ['Kolom', 'Deskripsi', 'Nilai Valid', 'Wajib?'],
            ['type', 'Tipe soal', 'multiple_choice | true_false | essay', 'Ya'],
            ['question_text', 'Teks soal / pertanyaan', 'Teks bebas, max 5000 karakter', 'Ya'],
            ['option_a', 'Pilihan jawaban A', 'Teks bebas', 'Untuk MC/TF'],
            ['option_b', 'Pilihan jawaban B', 'Teks bebas', 'Untuk MC/TF'],
            ['option_c', 'Pilihan jawaban C', 'Teks bebas (kosong oke untuk TF)', 'Opsional'],
            ['option_d', 'Pilihan jawaban D', 'Teks bebas (kosong oke untuk TF)', 'Opsional'],
            ['correct_option', 'Huruf jawaban benar', 'a | b | c | d', 'Untuk MC/TF'],
            ['points', 'Poin soal', 'Angka 1–100 (default: 1)', 'Ya'],
            ['essay_answer_key', 'Kunci jawaban uraian (hanya untuk referensi admin)', 'Teks bebas', 'Opsional'],
            [''],
            ['Aturan Penting'],
            ['1. Jangan ubah nama kolom di baris pertama (header).'],
            ['2. Soal multiple_choice: isi option_a–option_d, correct_option = a/b/c/d.'],
            ['3. Soal true_false: option_a=Benar, option_b=Salah, correct_option=a atau b.'],
            ['4. Soal essay: biarkan option dan correct_option kosong.'],
            ['5. Baris kosong atau tipe tidak valid akan diabaikan otomatis.'],
            ['6. Format file: .xlsx, .xls, atau .csv | Maks ukuran: 5MB.'],
        ];

        foreach ($guide as $rowIdx => $row) {
            foreach ($row as $colIdx => $val) {
                $guideSheet->setCellValueByColumnAndRow($colIdx + 1, $rowIdx + 1, $val);
            }
        }

        $guideSheet->getStyle('A1')->applyFromArray(['font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '4F46E5']]]);
        $guideSheet->mergeCells('A1:D1');

        $guideSheet->getStyle('A3:D3')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => '6366F1']],
        ]);
        $guideSheet->getStyle('A3:D12')->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
        ]);
        $guideSheet->getStyle('A14')->applyFromArray(['font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'DC2626']]]);

        foreach (['A' => 20, 'B' => 45, 'C' => 45, 'D' => 14] as $col => $w) {
            $guideSheet->getColumnDimension($col)->setWidth($w);
        }
        $guideSheet->getStyle('B1:D1000')->getAlignment()->setWrapText(true);

        // Set active sheet
        $spreadsheet->setActiveSheetIndex(0);

        // Simpan
        $xlsxWriter = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        $xlsxWriter->save($dest);

        $this->info("✅ Template berhasil dibuat: {$dest}");
        return self::SUCCESS;
    }
}
