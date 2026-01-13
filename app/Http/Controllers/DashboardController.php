<?php

namespace App\Http\Controllers;

use App\Models\AssistanceLog;
use App\Models\Beneficiary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class DashboardController extends Controller
{
    /**
     * Display the dashboard with statistics.
     */
    public function index(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        // Base query for assistance logs
        $query = AssistanceLog::query();

        if ($startDate) {
            $query->whereDate('availment_date', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('availment_date', '<=', $endDate);
        }

        // Summary statistics
        $summary = [
            'total_beneficiaries' => Beneficiary::count(),
            'total_assistance' => (clone $query)->count(),
            'total_amount' => (clone $query)->sum('amount'),
            'unique_served' => (clone $query)->distinct('beneficiary_id')->count('beneficiary_id'),
        ];

        // Debug - write to file to verify controller is being called
        file_put_contents(storage_path('logs/dashboard_debug.txt'), 
            date('Y-m-d H:i:s') . ' - Summary: ' . json_encode($summary) . PHP_EOL, 
            FILE_APPEND
        );
        
        Log::info('Dashboard Summary:', $summary);

        // By Municipality - join with beneficiaries to get municipality
        $byMunicipality = (clone $query)
            ->join('beneficiaries', 'assistance_logs.beneficiary_id', '=', 'beneficiaries.id')
            ->selectRaw('beneficiaries.municipality, COUNT(*) as count, SUM(assistance_logs.amount) as total_amount')
            ->groupBy('beneficiaries.municipality')
            ->orderByDesc('total_amount')
            ->get();

        // By Assistance Type
        $byType = (clone $query)
            ->selectRaw('assistance_type, COUNT(*) as count, SUM(amount) as total_amount')
            ->groupBy('assistance_type')
            ->orderByDesc('total_amount')
            ->get();

        // Recent logs
        $recentLogs = AssistanceLog::with(['beneficiary', 'createdBy'])
            ->latest('availment_date')
            ->take(10)
            ->get()
            ->map(fn($log) => [
                'id' => $log->id,
                'availment_date' => $log->availment_date->format('M d, Y'),
                'beneficiary_name' => $log->beneficiary->full_name,
                'assistance_type' => $log->assistance_type,
                'amount' => number_format($log->amount, 2),
                'created_by' => $log->createdBy?->name ?? 'Unknown',
            ]);

        return Inertia::render('Dashboard', [
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'summary' => $summary,
            'byMunicipality' => $byMunicipality,
            'byType' => $byType,
            'recentLogs' => $recentLogs,
        ]);
    }

    /**
     * Export dashboard data to Excel.
     */
    public function export(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        // Build query
        $query = AssistanceLog::with(['beneficiary', 'createdBy']);

        if ($startDate) {
            $query->whereDate('availment_date', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('availment_date', '<=', $endDate);
        }

        $logs = $query->latest('availment_date')->get();

        // Prepare data
        $data = [
            ['DAMS Report - Generated: ' . now()->format('M d, Y h:i A')],
            ['Period: ' . ($startDate ?: 'All time') . ' to ' . ($endDate ?: 'Present')],
            [],
            ['Date', 'Beneficiary', 'Municipality', 'Type', 'Amount', 'Recorded By'],
        ];

        foreach ($logs as $log) {
            $data[] = [
                $log->availment_date->format('Y-m-d'),
                $log->beneficiary->full_name,
                $log->beneficiary->municipality,
                $log->assistance_type,
                $log->amount,
                $log->createdBy?->name ?? 'Unknown',
            ];
        }

        // Summary row
        $data[] = [];
        $data[] = ['', '', '', 'TOTAL:', $logs->sum('amount'), ''];

        // Create simple export
        $export = new class($data) implements \Maatwebsite\Excel\Concerns\FromArray {
            protected $data;
            public function __construct($data) { $this->data = $data; }
            public function array(): array { return $this->data; }
        };

        $filename = 'DAMS_Report_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download($export, $filename);
    }
}
