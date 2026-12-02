<?php

namespace App\DTO\Invoice;

use App\Models\BankAccount;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class InvoiceData
{
    public $userId;
    public $clientId;
    public $invoiceNumber;
    public $invoiceDate;
    public $dueDate;
    public $status = 'pending';
    public $subTotal;
    public $totalTax;
    public $totalDiscount;
    public $grandTotal;
    public $roundOff;
    public $taxableValue;
    public $cgstAmount;
    public $sgstAmount;
    public $igstAmount;
    public $totalDue;
    public $notes;
    public $terms;
    public $currencyCode;
    public $templateId;
    public $upiId;
    public $displayShippingStatus = 'N';
    public $items = [];
    public $sendStatus = false;
    public $isRecurring = false;
    public $paidStatus = false;

    // Bank transfer details
    public $bankAccountId = null;
    public $showBankDetails = 'N';
    public $bankDetailsJson = null; // snapshot (JSON string)

    public $convert_to_invoice;
    public $estimate_number;
    public $estimate_code;

    public static function fromRequest(Request $request, int $userId): self
    {
        $dto = new self();
        $dto->userId = $userId;
        $dto->clientId = $request->input('client_id');
        $dto->invoiceNumber = $request->input('invoice_number');
        $dto->invoiceDate = $request->input('invoice_date');
        $dto->dueDate = $request->input('due_date');
        $dto->subTotal = $request->input('hidden_sub_total');
        $dto->totalTax = $request->input('hidden_total_tax');
        $dto->totalDiscount = $request->input('hidden_total_discount');
        $dto->grandTotal = $request->input('hidden_grand_total');
        $dto->roundOff = $request->input('hidden_round_off');
        $dto->taxableValue = $request->input('hidden_total_taxable');
        $dto->cgstAmount = $request->input('hidden_total_cgst');
        $dto->sgstAmount = $request->input('hidden_total_sgst');
        $dto->igstAmount = $request->input('hidden_total_igst');
        $dto->totalDue = $request->input('hidden_total_due');
        $dto->notes = $request->input('notes');
        $dto->terms = $request->input('terms');
        $dto->currencyCode = $request->input('currency_code');
        $dto->templateId = $request->input('template_id');
        $dto->upiId =  $request->input('upi_id_payment_status') == 'on' ? $request->input('upi_id') : NULL;
        $dto->displayShippingStatus = $request->boolean('display_shipping_status') ? 'Y' : 'N';
        $dto->sendStatus = $request->boolean('send_status');
        $dto->isRecurring = $request->boolean('is_recurring');
        $dto->paidStatus = $request->boolean('paid_status');

        // Bank transfer details (validated: sirf apna + active account)
        if ($request->input('show_bank_details') === 'Y' && $request->filled('bank_account_id')) {
            $bank = BankAccount::forUser($userId)
                ->active()
                ->find($request->input('bank_account_id'));

            if ($bank) {
                $dto->showBankDetails = 'Y';
                $dto->bankAccountId = $bank->bank_account_id;
                $dto->bankDetailsJson = json_encode(self::bankSnapshot($bank));
            }
        }

        $dto->convert_to_invoice = $request->input('convert_to_invoice');
        $dto->estimate_number = $request->input('estimate_number');
        $dto->estimate_code = $request->input('estimate_code');


        $items = $request->input('item', []);
        $dto->items = [];

        if (is_array($items)) {
            foreach ($items as $item) {
                $dto->items[] = InvoiceItemData::fromArray($item)->toArray();
            }
        }

        return $dto;
    }

    /**
     * BankAccount::toSnapshot() se decrypted snapshot leta hai.
     * account_number DB me galat/purani APP_KEY se encrypted ho (DecryptException) to:
     *  - plain digits mile to wahi use karta hai (purane rows),
     *  - warna clear validation error deta hai (bank account re-save karne ko bolta hai),
     *    taaki invoice bina account number ke save na ho.
     */
    private static function bankSnapshot(BankAccount $bank): array
    {
        try {
            return $bank->toSnapshot();
        } catch (DecryptException $e) {
            $raw = (string) $bank->getRawOriginal('account_number');

            if (preg_match('/^[0-9]{6,20}$/', $raw)) {
                return [
                    'account_holder_name' => $bank->account_holder_name,
                    'bank_name'           => $bank->bank_name,
                    'account_number'      => $raw,
                    'ifsc_code'           => $bank->ifsc_code,
                    'branch_name'         => $bank->branch_name,
                    'account_type'        => $bank->account_type,
                ];
            }

            Log::error('Bank account number decrypt failed', [
                'bank_account_id' => $bank->bank_account_id,
            ]);

            throw ValidationException::withMessages([
                'bank_account_id' => 'Selected bank account number could not be read. Please re-save this bank account and try again.',
            ]);
        }
    }

    public function toCreateAttributes(string $invoiceCode): array
    {
        return [
            'user_id' => $this->userId,
            'client_id' => $this->clientId,
            'invoice_number' => $this->invoiceNumber,
            'invoice_date' => $this->invoiceDate,
            'due_date' => $this->dueDate,
            'status' => $this->status,
            'sub_total' => $this->subTotal,
            'total_tax' => $this->totalTax,
            'total_discount' => $this->totalDiscount,
            'grand_total' => $this->grandTotal,
            'round_off' => $this->roundOff,
            'taxable_value' => $this->taxableValue,
            'cgst_amount' => $this->cgstAmount,
            'sgst_amount' => $this->sgstAmount,
            'igst_amount' => $this->igstAmount,
            'total_due' => $this->totalDue,
            'notes' => $this->notes,
            'terms' => $this->terms,
            'currency_code' => $this->currencyCode,
            'item_json' => json_encode($this->items),
            'upi_id' => $this->upiId,
            'invoice_code' => $invoiceCode,
            'template_id' => $this->templateId,
            'display_shipping_status' => $this->displayShippingStatus,
            'bank_account_id' => $this->bankAccountId,
            'show_bank_details' => $this->showBankDetails,
            'bank_details_json' => $this->bankDetailsJson,
        ];
    }

    public function toUpdateAttributes(): array
    {
        return [
            'client_id' => $this->clientId,
            'invoice_number' => $this->invoiceNumber,
            'invoice_date' => $this->invoiceDate,
            'due_date' => $this->dueDate,
            'sub_total' => $this->subTotal,
            'total_tax' => $this->totalTax,
            'total_discount' => $this->totalDiscount,
            'grand_total' => $this->grandTotal,
            'round_off' => $this->roundOff,
            'taxable_value' => $this->taxableValue,
            'cgst_amount' => $this->cgstAmount,
            'sgst_amount' => $this->sgstAmount,
            'igst_amount' => $this->igstAmount,
            'total_due' => $this->totalDue,
            'notes' => $this->notes,
            'terms' => $this->terms,
            'currency_code' => $this->currencyCode,
            'item_json' => json_encode($this->items),
            'upi_id' => $this->upiId,
            'template_id' => $this->templateId,
            'display_shipping_status' => $this->displayShippingStatus,
            'bank_account_id' => $this->bankAccountId,
            'show_bank_details' => $this->showBankDetails,
            'bank_details_json' => $this->bankDetailsJson,
        ];
    }
}