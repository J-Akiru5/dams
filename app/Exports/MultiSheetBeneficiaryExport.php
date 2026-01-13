<?php

namespace App\Exports;

use App\Exports\Sheets\ByMunicipalitySheet;
use App\Exports\Sheets\ByEligibilitySheet;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\Exportable;

/**
 * MultiSheetBeneficiaryExport
 * 
 * Combines multiple sheets:
 * - Sheet 1: All Beneficiaries (filtered with calculated columns)
 * - Sheet 2: By Municipality (grouped summary)
 * - Sheet 3: By Eligibility (ELIGIBLE/BLOCKED summary)
 */
class MultiSheetBeneficiaryExport implements WithMultipleSheets
{
    use Exportable;

    protected ?array $filters;

    public function __construct(?array $filters = null)
    {
        $this->filters = $filters;
    }

    /**
     * Define the sheets to export
     */
    public function sheets(): array
    {
        return [
            new BeneficiaryExport($this->filters),
            new ByMunicipalitySheet($this->filters),
            new ByEligibilitySheet($this->filters),
        ];
    }
}
