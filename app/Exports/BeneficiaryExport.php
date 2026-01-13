<?php

namespace App\Exports;

use App\Models\Beneficiary;
use App\Services\EligibilityService;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Illuminate\Support\Collection;

/**
 * BeneficiaryExport - Main Sheet
 * 
 * Exports beneficiary data with advanced filtering and calculated columns.
 */
class BeneficiaryExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithTitle
{
    protected ?array $filters;
    protected EligibilityService $eligibilityService;
    protected array $eligibilityCache = [];

    public function __construct(?array $filters = null)
    {
        $this->filters = $filters ?? [];
        $this->eligibilityService = app(EligibilityService::class);
    }

    /**
     * Get collection of beneficiaries with filters applied
     */
    public function collection(): Collection
    {
        $query = Beneficiary::with(['assistanceLogs' => function ($q) {
            $q->latest('availment_date')->limit(1);
        }]);

        // Filter: Municipality (multiple)
        if (!empty($this->filters['municipalities'])) {
            $query->whereIn('municipality', $this->filters['municipalities']);
        }

        // Filter: Sex
        if (!empty($this->filters['sex'])) {
            $query->whereIn('sex', $this->filters['sex']);
        }

        // Filter: Age Range
        if (!empty($this->filters['age_min'])) {
            $maxBirthdate = now()->subYears((int) $this->filters['age_min'])->format('Y-m-d');
            $query->where('birthdate', '<=', $maxBirthdate);
        }
        if (!empty($this->filters['age_max'])) {
            $minBirthdate = now()->subYears((int) $this->filters['age_max'] + 1)->addDay()->format('Y-m-d');
            $query->where('birthdate', '>=', $minBirthdate);
        }

        // Filter: Registration Date Range
        if (!empty($this->filters['registered_from'])) {
            $query->whereDate('created_at', '>=', $this->filters['registered_from']);
        }
        if (!empty($this->filters['registered_to'])) {
            $query->whereDate('created_at', '<=', $this->filters['registered_to']);
        }

        // Filter: Assistance Type (beneficiaries who received this type)
        if (!empty($this->filters['assistance_types'])) {
            $query->whereHas('assistanceLogs', function ($q) {
                $q->whereIn('assistance_type', $this->filters['assistance_types']);
            });
        }

        $beneficiaries = $query->orderBy('last_name')->orderBy('first_name')->get();

        // Pre-calculate eligibility for performance
        foreach ($beneficiaries as $beneficiary) {
            $this->eligibilityCache[$beneficiary->id] = $this->eligibilityService->check($beneficiary);
        }

        // Filter: Eligibility Status (post-query since it's calculated)
        if (!empty($this->filters['eligibility'])) {
            $eligibilityFilters = $this->filters['eligibility'];
            $beneficiaries = $beneficiaries->filter(function ($beneficiary) use ($eligibilityFilters) {
                $status = $this->eligibilityCache[$beneficiary->id]->status;
                return in_array($status, $eligibilityFilters);
            });
        }

        return $beneficiaries;
    }

    /**
     * Map each row with calculated columns
     */
    public function map($beneficiary): array
    {
        $eligibility = $this->eligibilityCache[$beneficiary->id] ?? $this->eligibilityService->check($beneficiary);
        $lastLog = $beneficiary->assistanceLogs->first();

        return [
            $beneficiary->id,
            $beneficiary->last_name,
            $beneficiary->first_name,
            $beneficiary->middle_name,
            $beneficiary->suffix,
            $beneficiary->birthdate->format('Y-m-d'),
            $beneficiary->birthdate->age,
            $beneficiary->sex,
            $beneficiary->barangay,
            $beneficiary->municipality === 'OTHER' ? $beneficiary->municipality_other : $beneficiary->municipality,
            $beneficiary->contact_number,
            $beneficiary->created_at->format('Y-m-d'),
            // Calculated columns
            $eligibility->status,
            $eligibility->daysRemaining ?? 'N/A',
            $eligibility->refreshDate?->format('Y-m-d') ?? 'N/A',
            $lastLog?->availment_date?->format('Y-m-d') ?? 'Never',
            $lastLog?->assistance_type ?? 'N/A',
            $lastLog?->amount ?? 0,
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
            'AGE',
            'SEX',
            'BARANGAY',
            'MUNICIPALITY',
            'CONTACT NUMBER',
            'REGISTERED DATE',
            // Calculated columns
            'ELIGIBILITY STATUS',
            'DAYS UNTIL ELIGIBLE',
            'ELIGIBILITY REFRESH DATE',
            'LAST AVAILMENT DATE',
            'LAST ASSISTANCE TYPE',
            'LAST AMOUNT',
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
                    'startColor' => ['rgb' => '1976D2'],
                ],
            ],
        ];
    }

    /**
     * Sheet title
     */
    public function title(): string
    {
        return 'All Beneficiaries';
    }

    /**
     * Get count of filtered records (for preview)
     */
    public static function getFilteredCount(?array $filters = null): int
    {
        $export = new self($filters);
        return $export->collection()->count();
    }
}
