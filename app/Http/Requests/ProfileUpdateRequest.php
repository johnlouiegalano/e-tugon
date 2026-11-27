<?php

namespace App\Http\Requests;

use App\Support\PhilippineMobileNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Strip whitespace and dashes from contact_number before validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->exists('contact_number')) {
            $this->merge([
                'contact_number' => PhilippineMobileNumber::sanitize(
                    $this->input('contact_number'),
                    emptyAsNull: true
                ),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'contact_number' => PhilippineMobileNumber::rules(required: false),
            'purok' => ['nullable', 'string', 'max:50'],
            'avatar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contact_number.regex' => PhilippineMobileNumber::ERROR_MESSAGE,
        ];
    }
}
