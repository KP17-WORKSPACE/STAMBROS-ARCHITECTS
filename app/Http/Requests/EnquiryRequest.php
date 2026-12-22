<?php

namespace App\Http\Requests;

use App\Models\Lead;
use App\Services\Crm\EnquiryGuard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EnquiryRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'phone' => ['nullable', 'string', 'max:25', 'regex:/^[\d\s()+.-]{7,}$/'],
            'message' => 'required|string|max:3000',
            'service' => 'nullable|string|max:190',
            'project_category' => ['nullable', Rule::in(Lead::CATEGORIES)],
            'project_area' => 'nullable|numeric|min:1|max:99999999',
            'project_location' => 'nullable|string|max:190',
        ];
    }

    public function messages()
    {
        return ['phone.regex' => 'Please check the phone number.'];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if (!$this->isSpam() && !EnquiryGuard::passes($this->input('form_token'))) {
                $validator->errors()->add('form_token', 'Please check your details and send the form again.');
            }
        });
    }

    /** People never see this field. */
    public function isSpam(): bool
    {
        return (string) $this->input('company_website') !== '';
    }

    /** Errors are shown inside the contact form, so go back to it. */
    protected function getRedirectUrl()
    {
        return url()->previous() . '#contact';
    }
}
