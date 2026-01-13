<?php

namespace App\Exports;

use App\Models\Beneficiary;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * BeneficiaryExport
 * 
 * Exports beneficiary data to Excel for reporting and backup.
 */
class BeneficiaryExport implements FromQuery, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    protected ?string $municipality;
    protected ?string $search;

    public function __construct(?string $municipality = null, ?string $search = null)
    {
        $this->municipality = $municipality;
        $this->search = $search;
    }

    /**
     * Build query for export
     */
    public function query()
    {
        $query = Beneficiary::query();

        if ($this->municipality) {
            $query->where('municipality', $this->municipality);
        }

        if ($this->search) {
            $search = strtoupper($this->search);
            $query->where(function ($q) use ($search) {
                $q->where('last_name', 'like', "%{$search}%")
                  ->orWhere('first_name', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('last_name')->orderBy('first_name');
    }

    /**
     * Map each row
     */
    public function map($beneficiary): array
    {
        return [
            $beneficiary->id,
            $beneficiary->last_name,
            $beneficiary->first_name,
            $beneficiary->middle_name,
            $beneficiary->suffix,
            $beneficiary->birthdate->format('Y-m-d'),
            $beneficiary->sex,
            $beneficiary->barangay,
            $beneficiary->municipality,
            $beneficiary->municipality_other,
            $beneficiary->contact_number,
            $beneficiary->created_at->format('Y-m-d H:i'),
        ];
    }

    /**
     * Define column headings
     */
    public function headings(): array
    {
        return [
            'ID',
            'LAST NAME',
            'FIRST NAME',
            'MIDDLE NAME',
            'SUFFIX',
            'BIRTHDATE',
            'SEX',
            'BARANGAY',
            'MUNICIPALITY',
            'MUNICIPALITY (OTHER)',
            'CONTACT NUMBER',
            'REGISTERED DATE',
        ];
    }

    /**
     * Apply styles
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1976D2'], // Primary blue
                ],
            ],
        ];
    }
}
