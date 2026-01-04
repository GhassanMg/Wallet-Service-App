<?php

namespace App\Http\Requests;

use App\Http\Requests\Shared\MainRequest;

class TransferRequest extends MainRequest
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
            'from_wallet_id' => 'required|integer|exists:wallets,id',
            'to_wallet_id' => 'required|integer|exists:wallets,id|different:from_wallet_id',
            'amount' => 'required|numeric|min:0.01', // In major units (dollars)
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
            'from_wallet_id.required' => 'Source wallet ID is required.',
            'from_wallet_id.exists' => 'Source wallet does not exist.',
            'to_wallet_id.required' => 'Destination wallet ID is required.',
            'to_wallet_id.exists' => 'Destination wallet does not exist.',
            'to_wallet_id.different' => 'Cannot transfer to the same wallet.',
            'amount.required' => 'Amount is required.',
            'amount.numeric' => 'Amount must be a number.',
            'amount.min' => 'Amount must be greater than zero.',
        ];
    }
}
