<?php

namespace App\Exports\Sheets;

use App\Models\Beneficiary;
use App\Models\AssistanceLog;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Facades\DB;

/**
 * Summary sheet grouped by Municipality
 */
class ByMunicipalitySheet implements FromCollection, WithHeadings, WithStyles, ShouldAutoSize, WithTitle
{
    protected ?array $filters;

    public function __construct(?array $filters = null)
    {
        $this->filters = $filters ?? [];
    }

    public function collection()
    {
        $query = DB::table('beneficiaries')
            ->select(
                'municipality',
                DB::raw('COUNT(*) as total_beneficiaries'),
                DB::raw('SUM(CASE WHEN sex = "MALE" THEN 1 ELSE 0 END) as male_count'),
                DB::raw('SUM(CASE WHEN sex = "FEMALE" THEN 1 ELSE 0 END) as female_count')
            )
            ->groupBy('municipality')
            ->orderBy('municipality');

        // Apply municipality filter if set
        if (!empty($this->filters['municipalities'])) {
            $query->whereIn('municipality', $this->filters['municipalities']);
        }

        $municipalityData = $query->get();

        // Add assistance stats
        return $municipalityData->map(function ($row) {
            $assistanceStats = AssistanceLog::join('beneficiaries', 'assistance_logs.beneficiary_id', '=', 'beneficiaries.id')
                ->where('beneficiaries.municipality', $row->municipality)
                ->selectRaw('COUNT(*) as assistance_count, SUM(amount) as total_amount')
                ->first();

            return [
                'municipality' => $row->municipality === 'OTHER' ? 'Other' : $row->municipality,
                'total_beneficiaries' => $row->total_beneficiaries,
                'male_count' => $row->male_count,
                'female_count' => $row->female_count,
                'assistance_count' => $assistanceStats->assistance_count ?? 0,
                'total_amount' => number_format($assistanceStats->total_amount ?? 0, 2),
            ];
        });
    }

    public function headings(): array
    {
        return [
            'MUNICIPALITY',
            'TOTAL BENEFICIARIES',
            'MALE',
            'FEMALE',
            'TOTAL ASSISTANCE',
            'TOTAL AMOUNT DISBURSED',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '2E7D32'], // Green
                ],
            ],
        ];
    }

    public function title(): string
    {
        return 'By Municipality';
    }
}
