<?php

namespace App\Exports\Sheets;

use App\Models\Beneficiary;
use App\Services\EligibilityService;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Collection;

/**
 * Summary sheet grouped by Eligibility Status
 */
class ByEligibilitySheet implements FromCollection, WithHeadings, WithStyles, ShouldAutoSize, WithTitle
{
    protected ?array $filters;
    protected EligibilityService $eligibilityService;

    public function __construct(?array $filters = null)
    {
        $this->filters = $filters ?? [];
        $this->eligibilityService = app(EligibilityService::class);
    }

    public function collection(): Collection
    {
        $query = Beneficiary::with(['assistanceLogs' => function ($q) {
            $q->latest('availment_date');
        }]);

        // Apply municipality filter if set
        if (!empty($this->filters['municipalities'])) {
            $query->whereIn('municipality', $this->filters['municipalities']);
        }

        $beneficiaries = $query->get();

        // Group by eligibility status
        $eligible = collect();
        $blocked = collect();

        foreach ($beneficiaries as $beneficiary) {
            $result = $this->eligibilityService->check($beneficiary);
            if ($result->isEligible()) {
                $eligible->push($beneficiary);
            } else {
                $blocked->push($beneficiary);
            }
        }

        // Calculate statistics for each group
        return collect([
            [
                'status' => 'ELIGIBLE',
                'count' => $eligible->count(),
                'male' => $eligible->where('sex', 'MALE')->count(),
                'female' => $eligible->where('sex', 'FEMALE')->count(),
                'avg_age' => round($eligible->avg(fn($b) => $b->birthdate->age) ?? 0, 1),
                'total_assistance' => $eligible->sum(fn($b) => $b->assistanceLogs->count()),
                'total_amount' => number_format($eligible->sum(fn($b) => $b->assistanceLogs->sum('amount')), 2),
            ],
            [
                'status' => 'BLOCKED',
                'count' => $blocked->count(),
                'male' => $blocked->where('sex', 'MALE')->count(),
                'female' => $blocked->where('sex', 'FEMALE')->count(),
                'avg_age' => round($blocked->avg(fn($b) => $b->birthdate->age) ?? 0, 1),
                'total_assistance' => $blocked->sum(fn($b) => $b->assistanceLogs->count()),
                'total_amount' => number_format($blocked->sum(fn($b) => $b->assistanceLogs->sum('amount')), 2),
            ],
            [
                'status' => 'TOTAL',
                'count' => $beneficiaries->count(),
                'male' => $beneficiaries->where('sex', 'MALE')->count(),
                'female' => $beneficiaries->where('sex', 'FEMALE')->count(),
                'avg_age' => round($beneficiaries->avg(fn($b) => $b->birthdate->age) ?? 0, 1),
                'total_assistance' => $beneficiaries->sum(fn($b) => $b->assistanceLogs->count()),
                'total_amount' => number_format($beneficiaries->sum(fn($b) => $b->assistanceLogs->sum('amount')), 2),
            ],
        ]);
    }

    public function headings(): array
    {
        return [
            'ELIGIBILITY STATUS',
            'BENEFICIARY COUNT',
            'MALE',
            'FEMALE',
            'AVG AGE',
            'TOTAL ASSISTANCE',
            'TOTAL AMOUNT',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'F57C00'], // Orange
                ],
            ],
            // Style ELIGIBLE row (green)
            2 => [
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E8F5E9'],
                ],
            ],
            // Style BLOCKED row (red)
            3 => [
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'FFEBEE'],
                ],
            ],
            // Style TOTAL row (bold)
            4 => [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E3F2FD'],
                ],
            ],
        ];
    }

    public function title(): string
    {
        return 'By Eligibility';
    }
}
