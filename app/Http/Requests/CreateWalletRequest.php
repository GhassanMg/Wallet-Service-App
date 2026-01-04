<?php

namespace App\Http\Requests;

use App\Http\Requests\Shared\MainRequest;

class CreateWalletRequest extends MainRequest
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
     *
     *
     */
    public function rules(): array
    {
        return [
            'owner_name' => 'required|string|min:2|max:255',
            'currency' => 'required|string|size:3|regex:/^[A-Z]{3}$/',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'currency.size' => 'Currency must be a 3-letter ISO code (e.g., USD, EUR).',
            'currency.regex' => 'Currency must be uppercase letters only (e.g., USD, EUR).',
        ];
    }
}
