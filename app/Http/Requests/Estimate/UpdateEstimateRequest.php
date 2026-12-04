<?php

namespace App\Http\Requests\Estimate;

use Illuminate\Validation\Rule;

class UpdateEstimateRequest extends StoreEstimateRequest
{
    /**
     * Validation rules for updating an estimate.
     */
    public function rules(): array
    {
        $rules = parent::rules();

        $rules['estimate_code'] = [
            'required',
            'string',
            Rule::exists('estimates', 'estimate_code')
                ->where('user_id', auth()->id()), // sirf apna estimate update ho
        ];

        $rules['estimate_number'] = [
            'required',
            'string',
            'max:100', // DB column VARCHAR(100)
            Rule::unique('estimates', 'estimate_number')
                ->where('user_id', auth()->id())
                ->ignore($this->input('estimate_code'), 'estimate_code'),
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
            'estimate_code.required' => 'Estimate code is required.',
            'estimate_code.exists'   => 'The selected estimate does not exist.',
            'estimate_number.unique' => 'This estimate number already exists. Please use a different number.',

            'show_bank_details.in'        => 'Invalid bank details option.',
            'bank_account_id.required_if' => 'Please select a bank account to show on the estimate.',
            'bank_account_id.integer'     => 'Invalid bank account.',
            'bank_account_id.exists'      => 'Selected bank account is invalid or inactive.',
        ]);
    }
}