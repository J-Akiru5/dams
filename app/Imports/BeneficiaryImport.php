<?php

namespace App\Imports;

use App\Models\Beneficiary;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Validators\Failure;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/**
 * BeneficiaryImport
 * 
 * Handles batch import of beneficiaries from Excel files.
 * Implements chunking for memory efficiency (50,000+ rows support).
 * Uses SkipsOnFailure to continue importing valid rows while collecting errors.
 */
class BeneficiaryImport implements ToCollection, WithHeadingRow, WithChunkReading, WithBatchInserts, SkipsOnFailure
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
     * Track imported count
     */
    protected int $importedCount = 0;

    /**
     * Track skipped count
     */
    protected int $skippedCount = 0;

    /**
     * Custom failures with row data
     */
    protected array $customFailures = [];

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
                $this->customFailures[] = [
                    'row' => $rowNumber,
                    'data' => $row->toArray(),
                    'errors' => $validator->errors()->all(),
                ];
                $this->skippedCount++;
                continue;
            }

            // Check for duplicates
            $duplicate = $this->checkDuplicate($data);
            if ($duplicate) {
                $this->customFailures[] = [
                    'row' => $rowNumber,
                    'data' => $row->toArray(),
                    'errors' => ["Duplicate: Matches existing record #{$duplicate->id} ({$duplicate->full_name})"],
                ];
                $this->skippedCount++;
                continue;
            }

            // Create beneficiary
            try {
                Beneficiary::create($data);
                $this->importedCount++;
            } catch (\Exception $e) {
                $this->customFailures[] = [
                    'row' => $rowNumber,
                    'data' => $row->toArray(),
                    'errors' => ["Database Error: " . $e->getMessage()],
                ];
                $this->skippedCount++;
            }
        }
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

    /**
     * Clean and uppercase string
     */
    protected function cleanString(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }
        return strtoupper(trim($value));
    }

    /**
     * Parse date from various formats
     */
    protected function parseDate($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        // If it's a numeric Excel timestamp
        if (is_numeric($value)) {
            try {
                return Date::excelToDateTimeObject($value)->format('Y-m-d');
            } catch (\Exception $e) {
                return null;
            }
        }

        // Try to parse string date
        $timestamp = strtotime($value);
        if ($timestamp !== false) {
            return date('Y-m-d', $timestamp);
        }

        return null;
    }

    /**
     * Parse sex/gender field
     */
    protected function parseSex(?string $value): ?string
    {
        $value = strtoupper(trim($value ?? ''));
        
        if (in_array($value, ['M', 'MALE', 'LALAKI'])) {
            return 'MALE';
        }
        if (in_array($value, ['F', 'FEMALE', 'BABAE'])) {
            return 'FEMALE';
        }
        
        return null;
    }

    /**
     * Parse municipality with validation
     */
    protected function parseMunicipality(?string $value): ?string
    {
        $value = strtoupper(trim($value ?? ''));
        
        if (in_array($value, $this->validMunicipalities)) {
            return $value;
        }
        
        // Map common variations
        $mappings = [
            'STA. BARBARA' => 'SANTA BARBARA',
            'STA BARBARA' => 'SANTA BARBARA',
            'N. LUCENA' => 'NEW LUCENA',
        ];
        
        if (isset($mappings[$value])) {
            return $mappings[$value];
        }
        
        // If not in district, mark as OTHER
        return 'OTHER';
    }

    /**
     * Parse and normalize contact number
     */
    protected function parseContactNumber(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        // Strip all non-numeric characters
        $cleaned = preg_replace('/[^0-9]/', '', $value);

        // Handle +63 prefix
        if (str_starts_with($cleaned, '63') && strlen($cleaned) === 12) {
            $cleaned = '0' . substr($cleaned, 2);
        }

        // Validate 11 digits starting with 09
        if (strlen($cleaned) === 11 && str_starts_with($cleaned, '09')) {
            return $cleaned;
        }

        return null;
    }

    /**
     * Check if row is empty
     */
    protected function isEmptyRow(Collection $row): bool
    {
        $lastName = $row['last_name'] ?? $row['surname'] ?? '';
        $firstName = $row['first_name'] ?? $row['firstname'] ?? '';
        
        return empty(trim($lastName)) && empty(trim($firstName));
    }

    /**
     * Check for duplicate beneficiary
     */
    protected function checkDuplicate(array $data): ?Beneficiary
    {
        return Beneficiary::where('last_name', $data['last_name'])
            ->where('first_name', $data['first_name'])
            ->where('birthdate', $data['birthdate'])
            ->first();
    }

    /**
     * Validation rules
     */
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

    /**
     * Custom validation messages
     */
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

    /**
     * Chunk size for memory efficiency
     */
    public function chunkSize(): int
    {
        return 1000;
    }

    /**
     * Batch insert size
     */
    public function batchSize(): int
    {
        return 500;
    }

    /**
     * Get import statistics
     */
    public function getStats(): array
    {
        return [
            'imported' => $this->importedCount,
            'skipped' => $this->skippedCount,
            'failures' => $this->customFailures,
        ];
    }

    /**
     * Get custom failures for error report
     */
    public function getCustomFailures(): array
    {
        return $this->customFailures;
    }
}
