<?php

namespace App\Http\Controllers;

use App\Exports\BeneficiaryExport;
use App\Exports\MultiSheetBeneficiaryExport;
use App\Exports\ImportErrorsExport;
use App\Imports\BeneficiaryImport;
use App\Models\Beneficiary;
use App\Services\EligibilityService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class ImportExportController extends Controller
{
    protected EligibilityService $eligibilityService;

    public function __construct(EligibilityService $eligibilityService)
    {
        $this->eligibilityService = $eligibilityService;
    }

    /**
     * Show the import/export page with filter options.
     */
    public function showImport()
    {
        // Get municipalities for dropdown
        $municipalities = [
            'ALIMODIAN', 'LEGANES', 'LEON', 'NEW LUCENA',
            'PAVIA', 'SAN MIGUEL', 'SANTA BARBARA', 'ZARRAGA', 'OTHER'
        ];

        // Get unique municipalities from database
        $usedMunicipalities = Beneficiary::distinct()
            ->pluck('municipality')
            ->filter()
            ->values();

        return Inertia::render('Import/Index', [
            'municipalities' => $municipalities,
            'usedMunicipalities' => $usedMunicipalities,
            'assistanceTypes' => ['MEDICAL', 'BURIAL', 'EDUCATIONAL'],
        ]);
    }

    /**
     * Preview export - returns count of records matching filters.
     */
    public function previewExport(Request $request)
    {
        $filters = $this->parseFilters($request);
        $count = BeneficiaryExport::getFilteredCount($filters);

        return response()->json([
            'count' => $count,
            'filters' => $filters,
        ]);
    }

    /**
     * Export beneficiaries with filters (multi-sheet).
     */
    public function export(Request $request)
    {
        $filters = $this->parseFilters($request);
        $fileName = 'DAMS_Beneficiaries_' . now()->format('Y-m-d_His') . '.xlsx';

        return Excel::download(
            new MultiSheetBeneficiaryExport($filters),
            $fileName
        );
    }

    /**
     * Export single sheet (beneficiaries only).
     */
    public function exportSingle(Request $request)
    {
        $filters = $this->parseFilters($request);
        $fileName = 'Beneficiaries_' . now()->format('Y-m-d_His') . '.xlsx';

        return Excel::download(
            new BeneficiaryExport($filters),
            $fileName
        );
    }

    /**
     * Parse filter parameters from request.
     */
    protected function parseFilters(Request $request): array
    {
        return [
            'municipalities' => $request->input('municipalities', []),
            'sex' => $request->input('sex', []),
            'eligibility' => $request->input('eligibility', []),
            'age_min' => $request->input('age_min'),
            'age_max' => $request->input('age_max'),
            'registered_from' => $request->input('registered_from'),
            'registered_to' => $request->input('registered_to'),
            'assistance_types' => $request->input('assistance_types', []),
        ];
    }

    /**
     * Preview import - validates file without actually importing
     */
    public function previewImport(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:51200'],
        ]);

        // Store file temporarily for later import
        $path = $request->file('file')->store('imports/temp', 'local');
        
        $import = new BeneficiaryImport(true); // Preview mode

        try {
            Excel::import($import, storage_path('app/' . $path));
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Failed to parse file: ' . $e->getMessage(),
            ], 422);
        }

        $results = $import->getPreviewResults();

        return response()->json([
            'success' => true,
            'temp_file' => $path,
            'summary' => [
                'new_count' => $results['new_count'],
                'duplicate_count' => $results['duplicate_count'],
                'error_count' => $results['error_count'],
            ],
            'new_records' => array_slice($results['new_records'], 0, 50), // Limit for display
            'duplicates' => $results['duplicates'],
            'errors' => $results['errors'],
        ]);
    }

    /**
     * Execute import with duplicate resolutions
     */
    public function resolveImport(Request $request)
    {
        $request->validate([
            'temp_file' => ['required', 'string'],
            'duplicate_actions' => ['array'],
        ]);

        $tempFile = $request->input('temp_file');
        $duplicateActions = $request->input('duplicate_actions', []);

        if (!file_exists(storage_path('app/' . $tempFile))) {
            return response()->json([
                'success' => false,
                'error' => 'Temporary file not found. Please re-upload.',
            ], 404);
        }

        $import = new BeneficiaryImport(false); // Actual import mode
        $import->setDuplicateActions($duplicateActions);

        try {
            Excel::import($import, storage_path('app/' . $tempFile));
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Import failed: ' . $e->getMessage(),
            ], 500);
        }

        // Clean up temp file
        @unlink(storage_path('app/' . $tempFile));

        $stats = $import->getStats();

        // Calculate eligibility for imported beneficiaries
        $eligibilitySummary = $this->calculateEligibilitySummary($stats['imported_ids'] ?? []);

        // Generate error report if needed
        $errorFile = null;
        if (count($stats['failures']) > 0) {
            $errorFileName = 'Import_Errors_' . now()->format('Y-m-d_His') . '.xlsx';
            $errorPath = 'imports/errors/' . $errorFileName;
            
            Excel::store(
                new ImportErrorsExport($stats['failures']),
                $errorPath,
                'public'
            );
            $errorFile = $errorPath;
        }

        return response()->json([
            'success' => true,
            'imported' => $stats['imported'],
            'skipped' => $stats['skipped'],
            'eligibility_summary' => $eligibilitySummary,
            'error_file' => $errorFile,
        ]);
    }

    /**
     * Handle direct file import (no preview).
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:51200'],
        ]);

        $import = new BeneficiaryImport();

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Exception $e) {
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }

        $stats = $import->getStats();

        // Calculate eligibility for imported beneficiaries
        $eligibilitySummary = $this->calculateEligibilitySummary($stats['imported_ids'] ?? []);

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
                ->with('errorFile', $errorPath)
                ->with('eligibilitySummary', $eligibilitySummary);
        }

        return redirect()->route('import.index')
            ->with('success', "Successfully imported {$stats['imported']} beneficiaries.")
            ->with('eligibilitySummary', $eligibilitySummary);
    }

    /**
     * Calculate eligibility summary for imported beneficiaries.
     */
    protected function calculateEligibilitySummary(array $beneficiaryIds): array
    {
        if (empty($beneficiaryIds)) {
            return ['eligible' => 0, 'blocked' => 0];
        }

        $beneficiaries = Beneficiary::whereIn('id', $beneficiaryIds)->get();
        $eligible = 0;
        $blocked = 0;

        foreach ($beneficiaries as $beneficiary) {
            $result = $this->eligibilityService->check($beneficiary);
            if ($result->isEligible()) {
                $eligible++;
            } else {
                $blocked++;
            }
        }

        return ['eligible' => $eligible, 'blocked' => $blocked];
    }

    /**
     * Download import template with dropdowns.
     */
    public function downloadTemplate()
    {
        return Excel::download(
            new \App\Exports\ImportTemplateExport(),
            'DAMS_Import_Template.xlsx'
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
