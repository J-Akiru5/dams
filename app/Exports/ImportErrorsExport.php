<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * ImportErrorsExport
 * 
 * Generates an Excel file containing failed import rows with error reasons.
 * This helps users identify and fix issues in their import file.
 */
class ImportErrorsExport implements FromArray, WithHeadings, WithStyles
{
    protected array $failures;

    public function __construct(array $failures)
    {
        $this->failures = $failures;
    }

    /**
     * Get array data for export
     */
    public function array(): array
    {
        return collect($this->failures)->map(function ($failure) {
            $data = $failure['data'] ?? [];
            
            return [
                $failure['row'],
                $data['last_name'] ?? $data['surname'] ?? '',
                $data['first_name'] ?? $data['firstname'] ?? '',
                $data['middle_name'] ?? $data['middlename'] ?? '',
                $data['birthdate'] ?? $data['birth_date'] ?? '',
                $data['sex'] ?? $data['gender'] ?? '',
                $data['barangay'] ?? $data['brgy'] ?? '',
                $data['municipality'] ?? $data['town'] ?? '',
                implode('; ', $failure['errors'] ?? []),
            ];
        })->toArray();
    }

    /**
     * Define column headings
     */
    public function headings(): array
    {
        return [
            'ROW #',
            'LAST NAME',
            'FIRST NAME',
            'MIDDLE NAME',
            'BIRTHDATE',
            'SEX',
            'BARANGAY',
            'MUNICIPALITY',
            'FAILURE REASON',
        ];
    }

    /**
     * Apply styles to worksheet
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            // Header row styling
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'D32F2F'], // Error red
                ],
            ],
            // Failure reason column (I) - wrap text
            'I' => ['alignment' => ['wrapText' => true]],
        ];
    }
}
