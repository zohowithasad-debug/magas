<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class ServiceRequestRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $document = File::types(['jpg', 'jpeg', 'png', 'webp', 'pdf'])->max('5mb');

        return [
            'contact_name' => 'required|string|max:120',
            'legal_name' => 'required|string|max:190',
            'address' => 'required|string|max:1000',
            'email' => 'required|email|max:190',
            'city' => 'required|string|max:120',
            'pin_code' => 'required|string|max:20',
            'mobile' => 'required|string|max:40',
            'service_type' => ['required', Rule::in(config('content.service_types'))],
            'delivery_place' => 'required|string|max:190',
            'scope' => 'required|string|max:3000',
            'budget' => 'required|numeric|min:1|max:999999999',
            'timeline' => 'required|string|max:190',
            'affiliate_code' => 'required|string|max:60',
            'signatory' => 'required|string|max:120',
            'facebook' => 'nullable|url:http,https|max:255',
            'linkedin' => 'nullable|url:http,https|max:255',
            'id_proof' => ['required', $document],
            'brochure' => ['nullable', $document],
            'certify' => 'accepted',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'contact_name' => 'name of the contact person',
            'legal_name' => 'legal name of entity',
            'address' => 'company full address',
            'mobile' => 'mobile number',
            'delivery_place' => 'place of delivery',
            'scope' => 'scope of work',
            'timeline' => 'timeline of delivery',
            'signatory' => 'authorised signatory',
            'id_proof' => 'ID proof',
            'brochure' => 'CV or brochure',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['certify.accepted' => 'Confirm that the information above is true.'];
    }
}
