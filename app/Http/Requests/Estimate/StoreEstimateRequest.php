<?php

namespace App\Http\Requests\Estimate;

use App\Http\Requests\JsonRequest;
use Illuminate\Validation\Rule;

class StoreEstimateRequest extends JsonRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Prepare the data for validation.
     *
     * NOTE: display_shipping_status / send_status / estimate_accept /
     * upi_id_payment_status ko yahan merge NAHI kiya, kyunki controller
     * abhi inhe 'on' / 'true' se compare karta hai.
     */
    protected function prepareForValidation(): void
    {
        $items = $this->input('item', []);

        if (is_array($items)) {
            foreach ($items as $index => $item) {
                foreach (['quantity', 'rate', 'discount', 'tax', 'amount'] as $field) {
                    if (isset($items[$index][$field])) {
                        $items[$index][$field] = $this->cleanNumericValue($item[$field]);
                    }
                }
            }
        }

        // Bank toggle OFF ho to bank_account_id ignore
        $showBank = $this->input('show_bank_details') === 'Y' ? 'Y' : 'N';

        $this->merge([
            'item'              => $items,
            'show_bank_details' => $showBank,
            'bank_account_id'   => $showBank === 'Y' ? $this->input('bank_account_id') : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'client_id' => [
                'required',
                // agar clients table me user_id column na ho to ->where hata dein
                Rule::exists('clients', 'client_id')->where('user_id', auth()->id()),
            ],

            'estimate_number' => [
                'required',
                'string',
                'max:100', // DB column VARCHAR(100)
                Rule::unique('estimates', 'estimate_number')
                    ->where('user_id', auth()->id()),
            ],

            'currency_code' => ['required', 'exists:currencies,currency_code'],

            // estimate ke templates alag table me hain (controller estimate_templates padhta hai)
            'template_id' => ['required', 'exists:estimate_templates,template_id'],

            'issue_date'  => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after_or_equal:issue_date'],

            // Items
            'item'                => ['required', 'array', 'min:1'],
            'item.*.item_id'      => ['nullable', 'exists:items,item_id'],
            'item.*.name'         => ['required', 'string', 'max:255'],
            'item.*.quantity'     => ['required', 'numeric', 'min:0.01'],
            'item.*.rate'         => ['required', 'numeric', 'min:0'],
            'item.*.discount'     => ['nullable', 'numeric', 'min:0'],
            'item.*.tax'          => ['nullable', 'numeric', 'min:0'],
            'item.*.amount'       => ['required', 'numeric', 'min:0'],
            'item.*.description'  => ['nullable', 'string'],
            'item.*.hsn'          => ['nullable', 'string', 'max:100'],

            // Totals (hidden fields)
            'hidden_sub_total'      => ['nullable', 'numeric'],
            'hidden_total_taxable'  => ['nullable', 'numeric'],
            'hidden_total_cgst'     => ['nullable', 'numeric'],
            'hidden_total_sgst'     => ['nullable', 'numeric'],
            'hidden_total_igst'     => ['nullable', 'numeric'],
            'hidden_total_tax'      => ['nullable', 'numeric'],
            'hidden_total_discount' => ['nullable', 'numeric'],
            'hidden_round_off'      => ['nullable', 'numeric'],
            'hidden_grand_total'    => ['required', 'numeric', 'min:0'],

            'notes' => ['nullable', 'string'],
            'terms' => ['nullable', 'string'],

            // UPI (DB column VARCHAR(50))
            'upi_id' => ['nullable', 'string', 'max:50'],

            // Bank transfer details
            'show_bank_details' => ['nullable', Rule::in(['Y', 'N'])],
            'bank_account_id'   => [
                'required_if:show_bank_details,Y',
                'nullable',
                'integer',
                Rule::exists('bank_accounts', 'bank_account_id')
                    ->where('user_id', auth()->id())
                    ->where('status', 1),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'client_id.required' => 'Please select a client for the estimate.',
            'client_id.exists'   => 'Selected client does not exist.',

            'estimate_number.required' => 'Estimate number is required.',
            'estimate_number.unique'   => 'This estimate number already exists. Please use a different number.',
            'estimate_number.max'      => 'Estimate number must not exceed 100 characters.',

            'currency_code.required' => 'Currency is required.',
            'currency_code.exists'   => 'Selected currency is invalid.',

            'template_id.required' => 'Please select a template for the estimate.',
            'template_id.exists'   => 'Selected template is invalid.',

            'issue_date.required' => 'Estimate date is required.',
            'issue_date.date'     => 'Estimate date must be a valid date.',

            'expiry_date.required'       => 'Expiry date is required.',
            'expiry_date.date'           => 'Expiry date must be a valid date.',
            'expiry_date.after_or_equal' => 'Expiry date must be on or after the estimate date.',

            'item.required' => 'Please add at least one item.',
            'item.array'    => 'Invalid estimate items.',
            'item.min'      => 'Please add at least one item.',

            'item.*.name.required'     => 'Item name is required.',
            'item.*.quantity.required' => 'Quantity is required.',
            'item.*.rate.required'     => 'Rate is required.',
            'item.*.amount.required'   => 'Amount is required.',

            'show_bank_details.in'        => 'Invalid bank details option.',
            'bank_account_id.required_if' => 'Please select a bank account to show on the estimate.',
            'bank_account_id.integer'     => 'Invalid bank account.',
            'bank_account_id.exists'      => 'Selected bank account is invalid or inactive.',
        ];
    }

    public function estimateData(): array
    {
        return $this->validated();
    }

    private function cleanNumericValue($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return preg_replace('/[^\d.\-]/', '', (string) $value);
    }
}