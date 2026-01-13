<?php

namespace App\Http\Controllers;

use App\Exports\BeneficiaryExport;
use App\Exports\ImportErrorsExport;
use App\Imports\BeneficiaryImport;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class ImportExportController extends Controller
{
    /**
     * Show the import page.
     */
    public function showImport()
    {
        return Inertia::render('Import/Index');
    }

    /**
     * Handle file import.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:51200'], // 50MB max
        ]);

        $import = new BeneficiaryImport();

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Exception $e) {
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }

        $stats = $import->getStats();

        // If there are failures, generate error report
        if (count($stats['failures']) > 0) {
            $errorFileName = 'Import_Errors_' . now()->format('Y-m-d_His') . '.xlsx';
            $errorPath = 'imports/errors/' . $errorFileName;
            
            Excel::store(
                new ImportErrorsExport($stats['failures']),
                $errorPath,
                'public'
            );

            return redirect()->route('import.index')
                ->with('success', "Imported {$stats['imported']} beneficiaries. {$stats['skipped']} rows skipped with errors.")
                ->with('errorFile', $errorPath);
        }

        return redirect()->route('import.index')
            ->with('success', "Successfully imported {$stats['imported']} beneficiaries.");
    }

    /**
     * Download import template.
     */
    public function downloadTemplate()
    {
        $templatePath = resource_path('templates/beneficiary_import_template.xlsx');
        
        // If template doesn't exist, generate a simple one
        if (!file_exists($templatePath)) {
            return $this->generateTemplate();
        }

        return response()->download($templatePath, 'DAMS_Import_Template.xlsx');
    }

    /**
     * Generate import template on-the-fly.
     */
    protected function generateTemplate()
    {
        $headers = [
            ['LAST_NAME', 'FIRST_NAME', 'MIDDLE_NAME', 'SUFFIX', 'BIRTHDATE', 'SEX', 'BARANGAY', 'MUNICIPALITY', 'CONTACT_NUMBER'],
            ['DELA CRUZ', 'JUAN', 'SANTOS', 'JR', '1985-05-15', 'MALE', 'POBLACION', 'PAVIA', '09171234567'],
            ['GARCIA', 'MARIA', 'LOPEZ', '', '1990-08-22', 'FEMALE', 'SAN ISIDRO', 'LEGANES', '09181234567'],
        ];

        return Excel::download(
            new class($headers) implements \Maatwebsite\Excel\Concerns\FromArray, \Maatwebsite\Excel\Concerns\WithStyles {
                private array $data;
                
                public function __construct(array $data) {
                    $this->data = $data;
                }
                
                public function array(): array {
                    return $this->data;
                }
                
                public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): array {
                    return [
                        1 => ['font' => ['bold' => true]],
                    ];
                }
            },
            'DAMS_Import_Template.xlsx'
        );
    }

    /**
     * Export beneficiaries to Excel.
     */
    public function export(Request $request)
    {
        $fileName = 'Beneficiaries_' . now()->format('Y-m-d_His') . '.xlsx';
        
        return Excel::download(
            new BeneficiaryExport(
                $request->municipality,
                $request->search
            ),
            $fileName
        );
    }

    /**
     * Download error report file.
     */
    public function downloadErrors(Request $request)
    {
        $path = $request->path;
        
        if (!$path || !file_exists(storage_path('app/public/' . $path))) {
            return back()->with('error', 'Error file not found.');
        }

        return response()->download(
            storage_path('app/public/' . $path),
            basename($path)
        );
    }
}
