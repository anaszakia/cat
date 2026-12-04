<?php

namespace App\Services;

use App\Models\QuestionPackage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Exception as SpreadsheetReaderException;

class QuestionWorkbookImporter
{
    private const SHEET_NAME = 'IMPORT_LENGKAP_DB';

    /**
     * @var list<string>
     */
    private const EXPECTED_HEADERS = [
        'no_soal',
        'kode_bab',
        'level_kognitif',
        'pertanyaan',
        'opsi_a',
        'opsi_b',
        'opsi_c',
        'opsi_d',
        'opsi_e',
        'kunci_jawaban',
        'bobot_nilai',
        'pembahasan',
    ];

    public function import(QuestionPackage $questionPackage, UploadedFile $file): int
    {
        $rows = $this->readRows($file);
        $questionNumbers = array_column($rows, 'no_soal');

        return DB::transaction(function () use ($questionPackage, $rows, $questionNumbers): int {
            $lockedPackage = QuestionPackage::query()
                ->whereKey($questionPackage->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $existingNumbers = $lockedPackage->questions()
                ->withTrashed()
                ->whereIn('no_soal', $questionNumbers)
                ->pluck('no_soal')
                ->all();

            if ($existingNumbers !== []) {
                $duplicates = implode(', ', array_unique($existingNumbers));

                $this->invalid("Nomor soal sudah ada di paket ini: {$duplicates}.");
            }

            $position = (int) ($lockedPackage->questions()->max('position') ?? 0);

            foreach ($rows as $row) {
                $question = $lockedPackage->questions()->create([
                    'no_soal' => $row['no_soal'],
                    'kode_bab' => $row['kode_bab'],
                    'level_kognitif' => $row['level_kognitif'],
                    'content' => $row['pertanyaan'],
                    'points' => $row['bobot_nilai'],
                    'pembahasan' => $row['pembahasan'],
                    'position' => ++$position,
                ]);

                $options = [];
                foreach ($row['options'] as $optionPosition => $option) {
                    $options[] = [
                        'content' => $option['content'],
                        'is_correct' => $option['label'] === $row['kunci_jawaban'],
                        'position' => $optionPosition,
                    ];
                }

                $question->options()->createMany($options);
            }

            return count($rows);
        });
    }

    /**
     * @return list<array{
     *     no_soal: int,
     *     kode_bab: string,
     *     level_kognitif: string,
     *     pertanyaan: string,
     *     options: list<array{label: string, content: string}>,
     *     kunci_jawaban: string,
     *     bobot_nilai: float,
     *     pembahasan: string|null
     * }>
     */
    private function readRows(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        if ($path === false) {
            $this->invalid('File Excel tidak dapat dibaca.');
        }

        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($path);
        } catch (SpreadsheetReaderException) {
            $this->invalid('File bukan workbook Excel .xlsx yang valid.');
        }

        $worksheet = $spreadsheet->getSheetByName(self::SHEET_NAME);
        if ($worksheet === null) {
            $this->invalid('Workbook harus memiliki sheet IMPORT_LENGKAP_DB.');
        }

        $lastRow = $worksheet->getHighestDataRow();
        if ($lastRow > 5001) {
            $this->invalid('Workbook melebihi batas 5.000 baris soal per impor.');
        }

        $worksheetRows = $worksheet->rangeToArray("A1:L{$lastRow}", null, false, false, false);
        $headerRow = array_shift($worksheetRows);
        if (! is_array($headerRow)) {
            $this->invalid('Sheet IMPORT_LENGKAP_DB tidak memiliki header.');
        }

        $headerPositions = [];
        foreach ($headerRow as $position => $header) {
            if (! is_string($header)) {
                continue;
            }

            $normalizedHeader = Str::lower(trim($header));
            if ($normalizedHeader !== '') {
                if (array_key_exists($normalizedHeader, $headerPositions)) {
                    $this->invalid("Header {$normalizedHeader} muncul lebih dari sekali.");
                }

                $headerPositions[$normalizedHeader] = $position;
            }
        }

        $missingHeaders = array_values(array_diff(self::EXPECTED_HEADERS, array_keys($headerPositions)));
        if ($missingHeaders !== []) {
            $this->invalid('Kolom wajib tidak ditemukan: '.implode(', ', $missingHeaders).'.');
        }

        $rows = [];
        $seenQuestionNumbers = $this->emptyQuestionNumberSet();

        foreach ($worksheetRows as $rowIndex => $worksheetRow) {
            if ($this->isEmptyRow($worksheetRow)) {
                continue;
            }

            $rowNumber = $rowIndex + 2;
            $values = [];
            foreach (self::EXPECTED_HEADERS as $header) {
                $values[$header] = $worksheetRow[$headerPositions[$header]] ?? null;
            }

            $questionNumberText = $this->textValue($values['no_soal']);
            $questionNumber = $questionNumberText === null
                ? false
                : filter_var($questionNumberText, FILTER_VALIDATE_INT);
            if ($questionNumber === false || $questionNumber < 1) {
                $this->invalid("Baris {$rowNumber}: no_soal harus berupa bilangan bulat positif.");
            }

            if (isset($seenQuestionNumbers[$questionNumber])) {
                $this->invalid("Baris {$rowNumber}: nomor soal {$questionNumber} muncul lebih dari sekali.");
            }
            $seenQuestionNumbers[$questionNumber] = true;

            $chapterCode = $this->requiredText($values['kode_bab'], 'kode_bab', $rowNumber, 255);
            $cognitiveLevel = $this->requiredText($values['level_kognitif'], 'level_kognitif', $rowNumber, 100);
            $questionText = $this->requiredText($values['pertanyaan'], 'pertanyaan', $rowNumber, 10000);

            $options = [];
            foreach (['A' => 'opsi_a', 'B' => 'opsi_b', 'C' => 'opsi_c', 'D' => 'opsi_d', 'E' => 'opsi_e'] as $label => $header) {
                $optionText = $this->textValue($values[$header]);
                if ($optionText === null) {
                    continue;
                }

                if (mb_strlen($optionText) > 1000) {
                    $this->invalid("Baris {$rowNumber}: {$header} maksimal 1.000 karakter.");
                }

                $options[] = [
                    'label' => $label,
                    'content' => $optionText,
                ];
            }

            if (count($options) < 2) {
                $this->invalid("Baris {$rowNumber}: soal harus memiliki minimal dua opsi.");
            }

            foreach ($options as $optionPosition => $option) {
                if ($option['label'] !== chr(65 + $optionPosition)) {
                    $this->invalid("Baris {$rowNumber}: opsi harus terisi berurutan mulai dari opsi A.");
                }
            }

            $answerKey = Str::upper($this->requiredText($values['kunci_jawaban'], 'kunci_jawaban', $rowNumber, 1));
            if (! in_array($answerKey, array_column($options, 'label'), true)) {
                $this->invalid("Baris {$rowNumber}: kunci_jawaban harus menunjuk opsi yang tersedia (A-E).");
            }

            $pointsText = $this->textValue($values['bobot_nilai']);
            if ($pointsText === null || ! is_numeric($pointsText)) {
                $this->invalid("Baris {$rowNumber}: bobot_nilai harus berupa angka.");
            }
            $points = (float) $pointsText;
            if ($points <= 0 || $points > 1000) {
                $this->invalid("Baris {$rowNumber}: bobot_nilai harus lebih besar dari 0 dan maksimal 1.000.");
            }

            $explanation = $this->textValue($values['pembahasan']);
            if ($explanation !== null && mb_strlen($explanation) > 20000) {
                $this->invalid("Baris {$rowNumber}: pembahasan maksimal 20.000 karakter.");
            }

            $rows[] = [
                'no_soal' => $questionNumber,
                'kode_bab' => $chapterCode,
                'level_kognitif' => $cognitiveLevel,
                'pertanyaan' => $questionText,
                'options' => $options,
                'kunci_jawaban' => $answerKey,
                'bobot_nilai' => $points,
                'pembahasan' => $explanation,
            ];
        }

        if ($rows === []) {
            $this->invalid('Sheet IMPORT_LENGKAP_DB tidak berisi data soal.');
        }

        return $rows;
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if ($this->textValue($value) !== null) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<int, true>
     */
    private function emptyQuestionNumberSet(): array
    {
        return [];
    }

    private function requiredText(mixed $value, string $field, int $rowNumber, int $maxLength): string
    {
        $text = $this->textValue($value);
        if ($text === null) {
            $this->invalid("Baris {$rowNumber}: {$field} wajib diisi.");
        }

        if (mb_strlen($text) > $maxLength) {
            $this->invalid("Baris {$rowNumber}: {$field} maksimal {$maxLength} karakter.");
        }

        return $text;
    }

    private function textValue(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages([
            'file' => $message,
        ]);
    }
}
