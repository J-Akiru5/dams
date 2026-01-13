<?php

namespace App\Imports;

use App\Models\Beneficiary;
use App\Services\EligibilityService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Spatie\Activitylog\Facades\CauserResolver;

/**
 * BeneficiaryImport
 * 
 * Handles batch import of beneficiaries from Excel files.
 * Supports:
 * - Preview mode (dry run) to validate without importing
 * - Duplicate detection with existing record details
 * - Separate tracking of new records, duplicates, and errors
 * - Post-import eligibility calculation
 */
class BeneficiaryImport implements ToCollection, WithHeadingRow, WithChunkReading, SkipsOnFailure
{
    use SkipsFailures;

    /**
     * Valid municipalities for validation
     */
    protected array $validMunicipalities = [
        'ALIMODIAN', 'LEGANES', 'LEON', 'NEW LUCENA',
        'PAVIA', 'SAN MIGUEL', 'SANTA BARBARA', 'ZARRAGA', 'OTHER'
    ];

    /**
     * Preview mode - don't actually import
     */
    protected bool $previewMode = false;

    /**
     * Track results
     */
    protected array $newRecords = [];
    protected array $duplicates = [];
    protected array $errors = [];
    protected array $importedIds = [];
    protected int $importedCount = 0;

    /**
     * Rows to force import (after duplicate review)
     */
    protected array $forceImportRows = [];

    /**
     * Action for each duplicate row (skip, update, import)
     */
    protected array $duplicateActions = [];

    /**
     * Captured user for activity logging
     */
    protected ?\App\Models\User $causer = null;

    public function __construct(bool $previewMode = false)
    {
        $this->previewMode = $previewMode;
        
        // Capture the authenticated user at construction time
        // This ensures activity logs have a causer even during batch imports
        $this->causer = Auth::user();
        
        // Set the global causer resolver for Spatie Activitylog
        // This ensures all model events during import will have the correct causer
        if ($this->causer) {
            CauserResolver::setCauser($this->causer);
        }
    }

    /**
     * Set rows to force import after review
     */
    public function setForceImportRows(array $rows): self
    {
        $this->forceImportRows = $rows;
        return $this;
    }

    /**
     * Set duplicate actions (row => action)
     */
    public function setDuplicateActions(array $actions): self
    {
        $this->duplicateActions = $actions;
        return $this;
    }

    /**
     * Process each chunk of rows
     */
    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2; // +2 for header row and 0-indexing

            // Skip empty rows
            if ($this->isEmptyRow($row)) {
                continue;
            }

            // Prepare data
            $data = $this->prepareRowData($row, $rowNumber);

            // Validate
            $validator = Validator::make($data, $this->rules(), $this->messages());

            if ($validator->fails()) {
                $this->errors[] = [
                    'row' => $rowNumber,
                    'data' => $this->formatRowForDisplay($row),
                    'errors' => $validator->errors()->all(),
                    'type' => 'validation_error',
                ];
                continue;
            }

            // Check for duplicates
            $existingBeneficiary = $this->checkDuplicate($data);
            
            if ($existingBeneficiary) {
                // Get eligibility for existing record
                $eligibilityService = app(EligibilityService::class);
                $eligibility = $eligibilityService->check($existingBeneficiary);

                $duplicateInfo = [
                    'row' => $rowNumber,
                    'data' => $this->formatRowForDisplay($row),
                    'existing' => [
                        'id' => $existingBeneficiary->id,
                        'full_name' => $existingBeneficiary->full_name,
                        'municipality' => $existingBeneficiary->municipality,
                        'registered_at' => $existingBeneficiary->created_at->format('M d, Y'),
                        'eligibility_status' => $eligibility->status,
                        'last_availment' => $existingBeneficiary->assistanceLogs()
                            ->latest('availment_date')
                            ->first()?->availment_date?->format('M d, Y') ?? 'Never',
                    ],
                    'type' => 'duplicate',
                ];

                // Check if user specified action for this row
                $action = $this->duplicateActions[$rowNumber] ?? null;

                if ($action === 'update') {
                    // Update existing record
                    if (!$this->previewMode) {
                        $existingBeneficiary->update($data);
                        $this->importedIds[] = $existingBeneficiary->id;
                        $this->importedCount++;
                    }
                    $duplicateInfo['resolved'] = 'updated';
                } elseif ($action === 'import') {
                    // Import as new record (force)
                    if (!$this->previewMode) {
                        $beneficiary = Beneficiary::create($data);
                        $this->importedIds[] = $beneficiary->id;
                        $this->importedCount++;
                    }
                    $duplicateInfo['resolved'] = 'imported_as_new';
                } else {
                    // Add to duplicates for review (or skip if action is 'skip')
                    $this->duplicates[] = $duplicateInfo;
                }
                continue;
            }

            // New record
            if ($this->previewMode) {
                $this->newRecords[] = [
                    'row' => $rowNumber,
                    'data' => $this->formatRowForDisplay($row),
                    'type' => 'new',
                ];
            } else {
                // Actually create
                try {
                    $beneficiary = Beneficiary::create($data);
                    $this->importedIds[] = $beneficiary->id;
                    $this->importedCount++;
                    $this->newRecords[] = [
                        'row' => $rowNumber,
                        'data' => $this->formatRowForDisplay($row),
                        'type' => 'imported',
                    ];
                } catch (\Exception $e) {
                    $this->errors[] = [
                        'row' => $rowNumber,
                        'data' => $this->formatRowForDisplay($row),
                        'errors' => ["Database Error: " . $e->getMessage()],
                        'type' => 'database_error',
                    ];
                }
            }
        }
    }

    /**
     * Format row for display in frontend
     */
    protected function formatRowForDisplay(Collection $row): array
    {
        return [
            'last_name' => $row['last_name'] ?? $row['surname'] ?? '',
            'first_name' => $row['first_name'] ?? $row['firstname'] ?? '',
            'middle_name' => $row['middle_name'] ?? '',
            'birthdate' => $row['birthdate'] ?? '',
            'sex' => $row['sex'] ?? '',
            'municipality' => $row['municipality'] ?? '',
            'barangay' => $row['barangay'] ?? '',
        ];
    }

    /**
     * Prepare row data with transformations
     */
    protected function prepareRowData(Collection $row, int $rowNumber): array
    {
        return [
            'last_name' => $this->cleanString($row['last_name'] ?? $row['surname'] ?? ''),
            'first_name' => $this->cleanString($row['first_name'] ?? $row['firstname'] ?? ''),
            'middle_name' => $this->cleanString($row['middle_name'] ?? $row['middlename'] ?? null),
            'suffix' => $this->cleanString($row['suffix'] ?? null),
            'birthdate' => $this->parseDate($row['birthdate'] ?? $row['birth_date'] ?? $row['dob'] ?? null),
            'sex' => $this->parseSex($row['sex'] ?? $row['gender'] ?? ''),
            'barangay' => $this->cleanString($row['barangay'] ?? $row['brgy'] ?? ''),
            'municipality' => $this->parseMunicipality($row['municipality'] ?? $row['town'] ?? ''),
            'municipality_other' => $this->cleanString($row['municipality_other'] ?? null),
            'contact_number' => $this->parseContactNumber($row['contact_number'] ?? $row['mobile'] ?? $row['phone'] ?? null),
        ];
    }

    // ... Helper methods remain the same ...

    protected function cleanString(?string $value): ?string
    {
        if (empty($value)) return null;
        return strtoupper(trim($value));
    }

    protected function parseDate($value): ?string
    {
        if (empty($value)) return null;
        if (is_numeric($value)) {
            try {
                return Date::excelToDateTimeObject($value)->format('Y-m-d');
            } catch (\Exception $e) {
                return null;
            }
        }
        $timestamp = strtotime($value);
        return $timestamp !== false ? date('Y-m-d', $timestamp) : null;
    }

    protected function parseSex(?string $value): ?string
    {
        $value = strtoupper(trim($value ?? ''));
        if (in_array($value, ['M', 'MALE', 'LALAKI'])) return 'MALE';
        if (in_array($value, ['F', 'FEMALE', 'BABAE'])) return 'FEMALE';
        return null;
    }

    protected function parseMunicipality(?string $value): ?string
    {
        $value = strtoupper(trim($value ?? ''));
        if (in_array($value, $this->validMunicipalities)) return $value;
        $mappings = [
            'STA. BARBARA' => 'SANTA BARBARA',
            'STA BARBARA' => 'SANTA BARBARA',
            'N. LUCENA' => 'NEW LUCENA',
        ];
        return $mappings[$value] ?? 'OTHER';
    }

    protected function parseContactNumber(?string $value): ?string
    {
        if (empty($value)) return null;
        $cleaned = preg_replace('/[^0-9]/', '', $value);
        if (str_starts_with($cleaned, '63') && strlen($cleaned) === 12) {
            $cleaned = '0' . substr($cleaned, 2);
        }
        if (strlen($cleaned) === 11 && str_starts_with($cleaned, '09')) {
            return $cleaned;
        }
        return null;
    }

    protected function isEmptyRow(Collection $row): bool
    {
        $lastName = $row['last_name'] ?? $row['surname'] ?? '';
        $firstName = $row['first_name'] ?? $row['firstname'] ?? '';
        return empty(trim($lastName)) && empty(trim($firstName));
    }

    protected function checkDuplicate(array $data): ?Beneficiary
    {
        return Beneficiary::where('last_name', $data['last_name'])
            ->where('first_name', $data['first_name'])
            ->where('birthdate', $data['birthdate'])
            ->first();
    }

    public function rules(): array
    {
        return [
            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'birthdate' => ['required', 'date', 'before_or_equal:today'],
            'sex' => ['required', 'in:MALE,FEMALE'],
            'barangay' => ['required', 'string', 'max:100'],
            'municipality' => ['required', 'in:' . implode(',', $this->validMunicipalities)],
        ];
    }

    public function messages(): array
    {
        return [
            'last_name.required' => 'Last Name is required',
            'first_name.required' => 'First Name is required',
            'birthdate.required' => 'Birthdate is required',
            'birthdate.date' => 'Invalid date format',
            'sex.required' => 'Sex is required',
            'sex.in' => 'Sex must be MALE or FEMALE',
            'barangay.required' => 'Barangay is required',
            'municipality.required' => 'Municipality is required',
        ];
    }

    public function chunkSize(): int
    {
        return 1000;
    }

    /**
     * Get preview results (for dry run)
     */
    public function getPreviewResults(): array
    {
        return [
            'new_count' => count($this->newRecords),
            'duplicate_count' => count($this->duplicates),
            'error_count' => count($this->errors),
            'new_records' => $this->newRecords,
            'duplicates' => $this->duplicates,
            'errors' => $this->errors,
        ];
    }

    /**
     * Get import statistics (for actual import)
     */
    public function getStats(): array
    {
        return [
            'imported' => $this->importedCount,
            'skipped' => count($this->duplicates),
            'failures' => $this->errors,
            'imported_ids' => $this->importedIds,
        ];
    }

    /**
     * Get custom failures for error report
     */
    public function getCustomFailures(): array
    {
        return $this->errors;
    }
}
