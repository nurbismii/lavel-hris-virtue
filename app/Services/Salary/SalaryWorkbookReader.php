<?php

namespace App\Services\Salary;

use App\Models\EmployeeSalaryHistory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use Illuminate\Validation\ValidationException;

class SalaryWorkbookReader
{
    public const LEGACY_HEADINGS = ['nik', 'gaji_pokok', 'tunjangan_tetap', 'tunjangan_tidak_tetap', 'berlaku_mulai', 'alasan', 'referensi'];
    public const HEADINGS = [
        ...self::LEGACY_HEADINGS,
        'uang_makan_per_hari',
        EmployeeSalaryHistory::FIXED_PAYROLL_COMPONENTS['L'],
        EmployeeSalaryHistory::FIXED_PAYROLL_COMPONENTS['M'],
        EmployeeSalaryHistory::FIXED_PAYROLL_COMPONENTS['O'],
        EmployeeSalaryHistory::FIXED_PAYROLL_COMPONENTS['U'],
        EmployeeSalaryHistory::FIXED_PAYROLL_COMPONENTS['V'],
    ];

    public function chunks(string $path): \Generator
    {
        $reader = new Xlsx();
        $reader->setReadDataOnly(true);
        $info = $reader->listWorksheetInfo($path);
        if (count($info) !== 1 || $info[0]['totalRows'] > (int) config('salary.import.max_rows', 10000) + 1
            || $info[0]['totalColumns'] > 20) {
            throw ValidationException::withMessages(['file' => 'Gunakan satu sheet, maksimal 10.000 baris, sesuai template.']);
        }
        $reader->setLoadSheetsOnly($info[0]['worksheetName']);
        $lastColumn = chr(64 + $info[0]['totalColumns']);
        $columns = $info[0]['totalColumns'] > 0 ? range('A', $lastColumn) : [];
        for ($start = 2; $start <= max(2, $info[0]['totalRows']); $start += 200) {
            $reader->setReadFilter(new class($start, $lastColumn) implements IReadFilter {
                public function __construct(private int $start, private string $lastColumn) {}
                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    return strlen($columnAddress) === 1 && $columnAddress <= $this->lastColumn
                        && ($row === 1 || ($row >= $this->start && $row < $this->start + 200));
                }
            });
            $book = $reader->load($path);
            try {
                $sheet = $book->getSheet(0);
                $headings = [];
                foreach ($columns as $column) {
                    $headings[] = strtolower(trim((string) $sheet->getCell($column . '1')->getValue()));
                }
                while (end($headings) === '') { array_pop($headings); }
                if ($headings !== self::HEADINGS && $headings !== self::LEGACY_HEADINGS) {
                    throw ValidationException::withMessages(['file' => 'Header tidak sesuai. Unduh dan gunakan template pembaruan gaji.']);
                }
                $hasValue = fn ($value) => $value !== null && $value !== '';
                $rows = [];
                for ($row = $start; $row <= min($start + 199, $info[0]['totalRows']); $row++) {
                    $values = [];
                    foreach ($columns as $column) {
                        $values[] = $sheet->getCell($column . $row)->getValue();
                    }
                    if (array_filter(array_slice($values, count($headings)), $hasValue)) {
                        throw ValidationException::withMessages(['file' => 'Ada isian pada kolom tanpa header. Gunakan kolom sesuai template pembaruan gaji.']);
                    }
                    if (array_filter($values, $hasValue)) {
                        $rows[$row] = array_combine($headings, array_slice($values, 0, count($headings)));
                    }
                }
            } finally {
                $book->disconnectWorksheets();
            }
            yield $rows;
        }
    }
}
