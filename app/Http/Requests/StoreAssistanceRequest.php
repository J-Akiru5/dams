<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssistanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            // Core fields
            'assistance_type' => ['required', 'in:MEDICAL,BURIAL,EDUCATIONAL'],
            'amount' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'availment_date' => ['required', 'date', 'before_or_equal:today'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            
            // MEDICAL specific
            'hospital_name' => ['nullable', 'required_if:assistance_type,MEDICAL', 'string', 'max:255'],
            'diagnosis' => ['nullable', 'required_if:assistance_type,MEDICAL', 'string', 'max:255'],
            
            // BURIAL specific
            'deceased_name' => ['nullable', 'required_if:assistance_type,BURIAL', 'string', 'max:255'],
            'deceased_relationship' => ['nullable', 'required_if:assistance_type,BURIAL', 'string', 'max:100'],
            
            // EDUCATIONAL specific
            'student_name' => ['nullable', 'required_if:assistance_type,EDUCATIONAL', 'string', 'max:255'],
            'school_name' => ['nullable', 'required_if:assistance_type,EDUCATIONAL', 'string', 'max:255'],
            
            // Force override (for blocked beneficiaries)
            'force_override' => ['nullable', 'boolean'],
            'justification_remarks' => ['nullable', 'required_if:force_override,true', 'string', 'max:1000'],
        ];
    }

    /**
     * Get custom validation messages.
     */
    public function messages(): array
    {
        return [
            'availment_date.before_or_equal' => 'Availment date cannot be in the future.',
            'hospital_name.required_if' => 'Hospital/Clinic Name is required for Medical assistance.',
            'diagnosis.required_if' => 'Diagnosis is required for Medical assistance.',
            'deceased_name.required_if' => 'Name of Deceased is required for Burial assistance.',
            'deceased_relationship.required_if' => 'Relationship to Deceased is required for Burial assistance.',
            'student_name.required_if' => 'Student Name is required for Educational assistance.',
            'school_name.required_if' => 'School Name is required for Educational assistance.',
            'justification_remarks.required_if' => 'Justification is required when overriding the eligibility block.',
        ];
    }

    /**
     * Get custom attribute names.
     */
    public function attributes(): array
    {
        return [
            'assistance_type' => 'Assistance Type',
            'availment_date' => 'Date of Availment',
            'hospital_name' => 'Hospital/Clinic Name',
            'deceased_name' => 'Name of Deceased',
            'deceased_relationship' => 'Relationship to Deceased',
            'student_name' => 'Student Name',
            'school_name' => 'School Name',
            'force_override' => 'Force Override',
            'justification_remarks' => 'Justification',
        ];
    }
}
