<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAssistanceRequest;
use App\Models\AssistanceLog;
use App\Models\Beneficiary;
use App\Services\EligibilityService;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Facades\Activity;

class AssistanceLogController extends Controller
{
    public function __construct(
        protected EligibilityService $eligibilityService,
    ) {}

    /**
     * Show the form for creating a new assistance log.
     */
    public function create(Beneficiary $beneficiary): Response
    {
        $eligibility = $this->eligibilityService->check($beneficiary);

        return Inertia::render('Assistance/Form', [
            'beneficiary' => [
                'id' => $beneficiary->id,
                'full_name' => $beneficiary->full_name,
                'last_name' => $beneficiary->last_name,
                'first_name' => $beneficiary->first_name,
                'barangay' => $beneficiary->barangay,
                'municipality' => $beneficiary->municipality,
            ],
            'eligibility' => $eligibility->toArray(),
            'assistanceTypes' => AssistanceLog::TYPES,
        ]);
    }

    /**
     * Store a newly created assistance log.
     */
    public function store(StoreAssistanceRequest $request, Beneficiary $beneficiary)
    {
        $eligibility = $this->eligibilityService->check($beneficiary);

        // Check if blocked and no force override
        if ($eligibility->isBlocked() && !$request->boolean('force_override')) {
            return back()->withErrors([
                'eligibility' => $eligibility->message,
            ]);
        }

        // Log override action if forced through
        if ($eligibility->isBlocked() && $request->boolean('force_override')) {
            activity()
                ->causedBy(Auth::user())
                ->performedOn($beneficiary)
                ->withProperties([
                    'justification' => $request->justification_remarks,
                    'eligibility_status' => $eligibility->toArray(),
                ])
                ->log('FORCE_OVERRIDE: 90-day rule bypassed');
        }

        // Create the assistance log
        $data = $request->validated();
        $data['created_by'] = Auth::id();
        
        // Remove override fields from data
        unset($data['force_override'], $data['justification_remarks']);

        $beneficiary->assistanceLogs()->create($data);

        return redirect()->route('beneficiaries.show', $beneficiary)
            ->with('success', 'Assistance recorded successfully.');
    }

    /**
     * Display the specified assistance log.
     */
    public function show(Beneficiary $beneficiary, AssistanceLog $assistanceLog): Response
    {
        // Ensure the assistance log belongs to the beneficiary
        if ($assistanceLog->beneficiary_id !== $beneficiary->id) {
            abort(404);
        }

        return Inertia::render('Assistance/Show', [
            'beneficiary' => [
                'id' => $beneficiary->id,
                'full_name' => $beneficiary->full_name,
            ],
            'assistanceLog' => [
                'id' => $assistanceLog->id,
                'assistance_type' => $assistanceLog->assistance_type,
                'amount' => number_format($assistanceLog->amount, 2),
                'availment_date' => $assistanceLog->availment_date->format('M d, Y'),
                'remarks' => $assistanceLog->remarks,
                'hospital_name' => $assistanceLog->hospital_name,
                'diagnosis' => $assistanceLog->diagnosis,
                'deceased_name' => $assistanceLog->deceased_name,
                'deceased_relationship' => $assistanceLog->deceased_relationship,
                'student_name' => $assistanceLog->student_name,
                'school_name' => $assistanceLog->school_name,
                'created_by' => $assistanceLog->createdBy->name ?? 'Unknown',
                'created_at' => $assistanceLog->created_at->format('M d, Y H:i'),
            ],
        ]);
    }
}
