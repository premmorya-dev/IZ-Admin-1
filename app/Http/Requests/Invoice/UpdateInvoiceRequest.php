<?php

namespace App\Http\Requests\Invoice;

use Illuminate\Validation\Rule;

class UpdateInvoiceRequest extends StoreInvoiceRequest
{
    /**
     * Validation rules for updating an invoice.
     */
    public function rules(): array
    {
        $rules = parent::rules();

        $rules['invoice_code'] = [
            'required',
            'string',
            'exists:invoices,invoice_code',
        ];

        $rules['invoice_number'] = [
            'required',
            'string',
            'max:100', // DB column VARCHAR(100)
            Rule::unique('invoices', 'invoice_number')
                ->where('user_id', auth()->id())
                ->ignore($this->input('invoice_code'), 'invoice_code'),
        ];
        // Bank transfer details
        $rules['show_bank_details'] = ['nullable', Rule::in(['Y', 'N'])];

        $rules['bank_account_id'] = [
            'required_if:show_bank_details,Y',
            'nullable',
            'integer',
            Rule::exists('bank_accounts', 'bank_account_id')
                ->where('user_id', auth()->id())
                ->where('status', 1),
        ];

        return $rules;
    }

    /**
     * Custom validation messages for update flow.
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'invoice_code.required' => 'Invoice code is required.',
            'invoice_code.exists'   => 'The selected invoice does not exist.',
            'invoice_number.unique' => 'This invoice number already exists. Please use a different number.',

            'show_bank_details.in'        => 'Invalid bank details option.',
            'bank_account_id.required_if' => 'Please select a bank account.',
            'bank_account_id.integer'     => 'Invalid bank account.',
            'bank_account_id.exists'      => 'Selected bank account is invalid or inactive.',
        ]);
    }
}
