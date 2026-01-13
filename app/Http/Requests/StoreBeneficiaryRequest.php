<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBeneficiaryRequest extends FormRequest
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
            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'suffix' => ['nullable', 'string', 'max:10'],
            'birthdate' => ['required', 'date', 'before_or_equal:today'],
            'sex' => ['required', 'in:MALE,FEMALE'],
            'barangay' => ['required', 'string', 'max:100'],
            'municipality' => ['required', 'in:ALIMODIAN,LEGANES,LEON,NEW LUCENA,PAVIA,SAN MIGUEL,SANTA BARBARA,ZARRAGA,OTHER'],
            'municipality_other' => ['nullable', 'required_if:municipality,OTHER', 'string', 'max:100'],
            'contact_number' => ['nullable', 'string', 'regex:/^(09|\+639)\d{9}$/'],
        ];
    }

    /**
     * Get custom validation messages.
     */
    public function messages(): array
    {
        return [
            'birthdate.before_or_equal' => 'Birthdate cannot be in the future.',
            'municipality_other.required_if' => 'Please specify the municipality when selecting "Other".',
            'contact_number.regex' => 'Phone number must be a valid Philippine mobile number (09XXXXXXXXX).',
        ];
    }

    /**
     * Get custom attribute names.
     */
    public function attributes(): array
    {
        return [
            'last_name' => 'Last Name',
            'first_name' => 'First Name',
            'middle_name' => 'Middle Name',
            'municipality_other' => 'Municipality (Other)',
            'contact_number' => 'Contact Number',
        ];
    }
}
