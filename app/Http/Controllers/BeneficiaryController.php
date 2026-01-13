<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBeneficiaryRequest;
use App\Http\Requests\UpdateBeneficiaryRequest;
use App\Models\Beneficiary;
use App\Services\DuplicateCheckService;
use App\Services\EligibilityService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BeneficiaryController extends Controller
{
    public function __construct(
        protected EligibilityService $eligibilityService,
        protected DuplicateCheckService $duplicateCheckService,
    ) {}

    /**
     * Display a listing of beneficiaries.
     */
    public function index(Request $request): Response
    {
        $query = Beneficiary::query();

        // Search filter
        if ($request->filled('search')) {
            $search = strtoupper($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('last_name', 'like', "%{$search}%")
                  ->orWhere('first_name', 'like', "%{$search}%")
                  ->orWhere('barangay', 'like', "%{$search}%");
            });
        }

        // Municipality filter
        if ($request->filled('municipality')) {
            $query->where('municipality', $request->municipality);
        }

        // Get paginated results with eligibility status
        $beneficiaries = $query->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(20)
            ->through(function ($beneficiary) {
                $eligibility = $this->eligibilityService->check($beneficiary);
                return [
                    'id' => $beneficiary->id,
                    'full_name' => $beneficiary->full_name,
                    'last_name' => $beneficiary->last_name,
                    'first_name' => $beneficiary->first_name,
                    'birthdate' => $beneficiary->birthdate->format('Y-m-d'),
                    'sex' => $beneficiary->sex,
                    'barangay' => $beneficiary->barangay,
                    'municipality' => $beneficiary->municipality,
                    'contact_number' => $beneficiary->contact_number,
                    'eligibility' => $eligibility->toArray(),
                ];
            });

        return Inertia::render('Beneficiaries/Index', [
            'beneficiaries' => $beneficiaries,
            'filters' => $request->only(['search', 'municipality']),
            'municipalities' => Beneficiary::SECOND_DISTRICT_MUNICIPALITIES,
        ]);
    }

    /**
     * Show the form for creating a new beneficiary.
     */
    public function create(): Response
    {
        return Inertia::render('Beneficiaries/Form', [
            'beneficiary' => null,
            'municipalities' => [...Beneficiary::SECOND_DISTRICT_MUNICIPALITIES, 'OTHER'],
            'potentialDuplicates' => [],
        ]);
    }

    /**
     * Store a newly created beneficiary.
     */
    public function store(StoreBeneficiaryRequest $request)
    {
        $beneficiary = Beneficiary::create($request->validated());

        return redirect()->route('beneficiaries.show', $beneficiary)
            ->with('success', 'Beneficiary registered successfully.');
    }

    /**
     * Display the specified beneficiary.
     */
    public function show(Beneficiary $beneficiary): Response
    {
        $eligibility = $this->eligibilityService->check($beneficiary);

        // Load assistance logs with the user who created them
        $beneficiary->load(['assistanceLogs' => function ($query) {
            $query->orderByDesc('availment_date')->with('createdBy');
        }]);

        return Inertia::render('Beneficiaries/Show', [
            'beneficiary' => [
                'id' => $beneficiary->id,
                'last_name' => $beneficiary->last_name,
                'first_name' => $beneficiary->first_name,
                'middle_name' => $beneficiary->middle_name,
                'suffix' => $beneficiary->suffix,
                'full_name' => $beneficiary->full_name,
                'birthdate' => $beneficiary->birthdate->format('Y-m-d'),
                'age' => $beneficiary->birthdate->age,
                'sex' => $beneficiary->sex,
                'barangay' => $beneficiary->barangay,
                'municipality' => $beneficiary->municipality,
                'municipality_other' => $beneficiary->municipality_other,
                'contact_number' => $beneficiary->contact_number,
                'is_out_of_district' => $beneficiary->is_out_of_district,
                'created_at' => $beneficiary->created_at->format('M d, Y'),
            ],
            'eligibility' => $eligibility->toArray(),
            'assistanceLogs' => $beneficiary->assistanceLogs->map(fn ($log) => [
                'id' => $log->id,
                'assistance_type' => $log->assistance_type,
                'amount' => number_format($log->amount, 2),
                'availment_date' => $log->availment_date->format('M d, Y'),
                'remarks' => $log->remarks,
                'created_by' => $log->createdBy->name ?? 'Unknown',
            ]),
        ]);
    }

    /**
     * Show the form for editing the specified beneficiary.
     */
    public function edit(Beneficiary $beneficiary): Response
    {
        // Check for potential duplicates when editing
        $potentialDuplicates = $this->duplicateCheckService->findPotentialMatches([
            'first_name' => $beneficiary->first_name,
            'last_name' => $beneficiary->last_name,
            'birthdate' => $beneficiary->birthdate,
        ], $beneficiary->id);

        return Inertia::render('Beneficiaries/Form', [
            'beneficiary' => [
                'id' => $beneficiary->id,
                'last_name' => $beneficiary->last_name,
                'first_name' => $beneficiary->first_name,
                'middle_name' => $beneficiary->middle_name,
                'suffix' => $beneficiary->suffix,
                'birthdate' => $beneficiary->birthdate->format('Y-m-d'),
                'sex' => $beneficiary->sex,
                'barangay' => $beneficiary->barangay,
                'municipality' => $beneficiary->municipality,
                'municipality_other' => $beneficiary->municipality_other,
                'contact_number' => $beneficiary->contact_number,
            ],
            'municipalities' => [...Beneficiary::SECOND_DISTRICT_MUNICIPALITIES, 'OTHER'],
            'potentialDuplicates' => $potentialDuplicates->map(fn ($b) => [
                'id' => $b->id,
                'full_name' => $b->full_name,
                'birthdate' => $b->birthdate->format('Y-m-d'),
                'municipality' => $b->municipality,
                'match_type' => $b->match_type ?? 'UNKNOWN',
            ]),
        ]);
    }

    /**
     * Update the specified beneficiary.
     */
    public function update(UpdateBeneficiaryRequest $request, Beneficiary $beneficiary)
    {
        $beneficiary->update($request->validated());

        return redirect()->route('beneficiaries.show', $beneficiary)
            ->with('success', 'Beneficiary updated successfully.');
    }

    /**
     * Remove the specified beneficiary (soft delete).
     */
    public function destroy(Beneficiary $beneficiary)
    {
        $beneficiary->delete();

        return redirect()->route('beneficiaries.index')
            ->with('success', 'Beneficiary deleted successfully.');
    }

    /**
     * API endpoint for duplicate checking (used by frontend).
     */
    public function checkDuplicates(Request $request)
    {
        $request->validate([
            'first_name' => 'required|string',
            'last_name' => 'required|string',
            'birthdate' => 'nullable|date',
        ]);

        $duplicates = $this->duplicateCheckService->findPotentialMatches([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'birthdate' => $request->birthdate,
        ], $request->exclude_id);

        return response()->json([
            'duplicates' => $duplicates->map(fn ($b) => [
                'id' => $b->id,
                'full_name' => $b->full_name,
                'birthdate' => $b->birthdate->format('Y-m-d'),
                'municipality' => $b->municipality,
                'match_type' => $b->match_type ?? 'UNKNOWN',
            ]),
        ]);
    }

    /**
     * Generate eligibility certificate PDF.
     */
    public function certificate(Beneficiary $beneficiary)
    {
        $eligibility = $this->eligibilityService->check($beneficiary);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.eligibility-certificate', [
            'beneficiary' => $beneficiary,
            'eligibility' => $eligibility,
            'generatedAt' => now(),
            'generatedBy' => auth()->user()->name,
        ]);

        $filename = 'Eligibility_Certificate_' . $beneficiary->id . '_' . now()->format('Ymd') . '.pdf';

        return $pdf->download($filename);
    }
}

