<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;

/**
 * ImportTemplateExport
 * 
 * Generates an import template with:
 * - Column headers
 * - Sample data rows
 * - Dropdown validation for Municipality and Sex
 * - Instructions sheet
 */
class ImportTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new ImportDataSheet(),
            new ImportInstructionsSheet(),
        ];
    }
}

/**
 * Main data entry sheet with headers, sample data, and dropdowns
 */
class ImportDataSheet implements FromArray, WithStyles, WithTitle, ShouldAutoSize
{
    public function array(): array
    {
        return [
            // Header row
            ['LAST_NAME', 'FIRST_NAME', 'MIDDLE_NAME', 'SUFFIX', 'BIRTHDATE', 'SEX', 'BARANGAY', 'MUNICIPALITY', 'CONTACT_NUMBER'],
            // Sample data rows
            ['DELA CRUZ', 'JUAN', 'SANTOS', 'JR', '1985-05-15', 'MALE', 'POBLACION', 'PAVIA', '09171234567'],
            ['GARCIA', 'MARIA', 'LOPEZ', '', '1990-08-22', 'FEMALE', 'SAN ISIDRO', 'LEGANES', '09181234567'],
            // Empty rows for data entry (with dropdowns applied)
            ['', '', '', '', '', '', '', '', ''],
            ['', '', '', '', '', '', '', '', ''],
            ['', '', '', '', '', '', '', '', ''],
            ['', '', '', '', '', '', '', '', ''],
            ['', '', '', '', '', '', '', '', ''],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        // Add dropdown validations for SEX column (F)
        $sexOptions = '"MALE,FEMALE"';
        for ($row = 2; $row <= 100; $row++) {
            $validation = $sheet->getCell("F{$row}")->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST);
            $validation->setErrorStyle(DataValidation::STYLE_STOP);
            $validation->setAllowBlank(false);
            $validation->setShowInputMessage(true);
            $validation->setShowErrorMessage(true);
            $validation->setShowDropDown(true);
            $validation->setFormula1($sexOptions);
            $validation->setErrorTitle('Invalid Input');
            $validation->setError('Please select MALE or FEMALE');
            $validation->setPromptTitle('Sex');
            $validation->setPrompt('Select MALE or FEMALE');
        }

        // Add dropdown validations for MUNICIPALITY column (H)
        $municipalities = '"ALIMODIAN,LEGANES,LEON,NEW LUCENA,PAVIA,SAN MIGUEL,SANTA BARBARA,ZARRAGA,OTHER"';
        for ($row = 2; $row <= 100; $row++) {
            $validation = $sheet->getCell("H{$row}")->getDataValidation();
            $validation->setType(DataValidation::TYPE_LIST);
            $validation->setErrorStyle(DataValidation::STYLE_WARNING);
            $validation->setAllowBlank(false);
            $validation->setShowInputMessage(true);
            $validation->setShowErrorMessage(true);
            $validation->setShowDropDown(true);
            $validation->setFormula1($municipalities);
            $validation->setErrorTitle('Outside District');
            $validation->setError('This municipality is outside the 2nd District. Select OTHER if needed.');
            $validation->setPromptTitle('Municipality');
            $validation->setPrompt('Select a municipality from the 2nd District');
        }

        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1976D2'],
                ],
            ],
            2 => [
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E3F2FD'],
                ],
                'font' => ['italic' => true, 'color' => ['rgb' => '666666']],
            ],
            3 => [
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E3F2FD'],
                ],
                'font' => ['italic' => true, 'color' => ['rgb' => '666666']],
            ],
        ];
    }

    public function title(): string
    {
        return 'Beneficiaries';
    }
}

/**
 * Instructions sheet explaining how to fill the template
 */
class ImportInstructionsSheet implements FromArray, WithStyles, WithTitle, ShouldAutoSize
{
    public function array(): array
    {
        return [
            ['DAMS IMPORT TEMPLATE INSTRUCTIONS'],
            [''],
            ['REQUIRED COLUMNS:'],
            ['Column', 'Description', 'Format/Validation'],
            ['LAST_NAME', 'Family name (uppercase)', 'Text, required'],
            ['FIRST_NAME', 'Given name (uppercase)', 'Text, required'],
            ['MIDDLE_NAME', 'Middle name (uppercase)', 'Text, optional'],
            ['SUFFIX', 'Name suffix', 'JR, SR, III, IV, etc.'],
            ['BIRTHDATE', 'Date of birth', 'YYYY-MM-DD format (e.g., 1985-05-15)'],
            ['SEX', 'Gender', 'Dropdown: MALE or FEMALE'],
            ['BARANGAY', 'Barangay name (uppercase)', 'Text, required'],
            ['MUNICIPALITY', '2nd District municipality', 'Dropdown: Select from list'],
            ['CONTACT_NUMBER', 'Mobile phone', '11-digit (e.g., 09171234567)'],
            [''],
            ['MUNICIPALITIES IN 2ND DISTRICT:'],
            ['ALIMODIAN, LEGANES, LEON, NEW LUCENA, PAVIA, SAN MIGUEL, SANTA BARBARA, ZARRAGA'],
            ['Select "OTHER" for municipalities outside the district (will show warning)'],
            [''],
            ['NOTES:'],
            ['- Sample data rows (rows 2-3) can be deleted or overwritten'],
            ['- Delete unused rows before importing'],
            ['- Duplicate entries (same name + birthdate) will be flagged for review'],
            ['- Names will be automatically converted to UPPERCASE'],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => '1976D2']],
            ],
            3 => [
                'font' => ['bold' => true, 'size' => 12],
            ],
            4 => [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E0E0E0'],
                ],
            ],
            15 => [
                'font' => ['bold' => true, 'size' => 12],
            ],
            19 => [
                'font' => ['bold' => true, 'size' => 12],
            ],
        ];
    }

    public function title(): string
    {
        return 'Instructions';
    }
}
