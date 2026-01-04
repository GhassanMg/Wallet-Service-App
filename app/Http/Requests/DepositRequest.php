<?php

namespace App\Http\Requests;

use App\Http\Requests\Shared\MainRequest;

class DepositRequest extends MainRequest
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
            'amount' => 'required|numeric|min:0.01', // In major units (dollars)
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Ensure Idempotency-Key header is present
        if (!$this->header('Idempotency-Key')) {
            $this->merge(['idempotency_key' => null]);
        }
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'amount.required' => 'Amount is required.',
            'amount.numeric' => 'Amount must be a number.',
            'amount.min' => 'Amount must be greater than zero.',
        ];
    }
}
