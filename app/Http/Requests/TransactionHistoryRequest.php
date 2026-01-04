<?php

namespace App\Http\Requests;

use App\Http\Requests\Shared\MainRequest;
use App\Models\Transaction;

class TransactionHistoryRequest extends MainRequest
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
            'type' => 'nullable|string|in:' . implode(',', [
                Transaction::TYPE_DEPOSIT,
                Transaction::TYPE_WITHDRAWAL,
                Transaction::TYPE_TRANSFER_DEBIT,
                Transaction::TYPE_TRANSFER_CREDIT
            ]),
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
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
            'type.in' => 'Invalid transaction type.',
            'date_to.after_or_equal' => 'End date must be after or equal to start date.',
        ];
    }
}
