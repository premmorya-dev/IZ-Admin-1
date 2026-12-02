<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Contracts\Encryption\DecryptException;
use Carbon\Carbon;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Str;

abstract class DocumentService
{
    protected $table;
    protected $codeField;
    protected $numberField;
    protected $dateField;
    protected $dueField;
    protected $idField;

    // ✅ new fields for flexibility
    protected $partyTable;       // 'clients' or 'vendors'
    protected $partyKey;         // 'client_id' or 'vendor_id'
    protected $partyAlias;       // 'client' or 'vendor'

    private $same_state;

    public function __construct()
    {
        // override in child
    }

    public function getDocumentData($code, $userId = null)
    {
        $userId = $userId ?? Auth::id();

        $partyAlias = $this->partyAlias;
        $partyTable = $this->partyTable;
        $partyKey   = $this->partyKey;

        $document = DB::table($this->table)
            ->select(
                "{$this->table}.*",
                'settings.*',
                'bank_accounts.account_holder_name',
                'bank_accounts.bank_name',
                'bank_accounts.account_number',
                'bank_accounts.account_number_last4',
                'bank_accounts.ifsc_code',
                'bank_accounts.branch_name',
                'bank_accounts.account_type',
                "{$partyTable}.*",
                'users.*',
                'mobile_country_list.country_code',

                "{$this->table}.notes",
                "{$this->table}.terms",

                "{$partyTable}.company_name as {$partyAlias}_company_name",
                "{$partyTable}.email as {$partyAlias}_email",
                "{$partyTable}.address_1 as {$partyAlias}_address_1",
                "{$partyTable}.address_2 as {$partyAlias}_address_2",
                "{$partyTable}.state_id as {$partyAlias}_state_id",
                "{$partyTable}.country_id as {$partyAlias}_country_id",
                "{$partyTable}.gst_number as {$partyAlias}_gst_number",
                "{$partyTable}.phone as {$partyAlias}_phone",
                "{$partyTable}.city as {$partyAlias}_city",
                "{$partyTable}.zip as {$partyAlias}_zip",

                'settings.company_name as user_company_name',
                'settings.email as user_email',
                'settings.address_1 as user_address_1',
                'settings.address_2 as user_address_2',
                'settings.state_id as user_state_id',
                'settings.country_id as user_country_id',
                'settings.user_gst_number as user_gst_number'
            )
            ->leftJoin('settings', 'settings.user_id', "{$this->table}.user_id")
            ->leftJoin($partyTable, "{$partyTable}.{$partyKey}", "{$this->table}.{$partyKey}")
            ->leftJoin('bank_accounts', "bank_accounts.bank_account_id", "{$this->table}.bank_account_id")
            ->leftJoin('users', "{$partyTable}.user_id", "{$this->table}.user_id")
            ->leftJoin('mobile_country_list', 'mobile_country_list.mobile_country_code_id', 'users.mobile_country_code_id')
            ->where("{$this->table}.{$this->codeField}", $code)
            ->where('users.user_id', $userId)
            ->first();

        if (!$document) {
            return null;
        }

        if ($partyTable  == 'clients') {
            if ($document->user_state_id == $document->client_state_id) {
                $this->same_state = true;
            } else {
                $this->same_state = false;
            }
        }

        if ($partyTable  == 'vendors') {
            if ($document->user_state_id == $document->vendor_state_id) {
                $this->same_state = true;
            } else {
                $this->same_state = false;
            }
        }

        // Bank transfer details (plain, safe) -> $document->bank_details (array | null)
        $document->bank_details = $this->resolveBankDetails($document);

        // Joined bank_accounts columns me account_number encrypted aata hai (query builder par cast nahi chalta).
        // Isliye in columns ko plain/snapshot values se replace kar do, taaki
        // {{..._account_number}} jaisa koi bhi placeholder $document->account_number padhe to plain number mile.
        $bd = $document->bank_details ?? [];
        $document->account_holder_name  = $bd['account_holder_name'] ?? '';
        $document->bank_name            = $bd['bank_name'] ?? '';
        $document->account_number       = $bd['account_number'] ?? '';
        $document->account_number_last4 = $bd['account_number_last4'] ?? '';
        $document->ifsc_code            = $bd['ifsc_code'] ?? '';
        $document->branch_name          = $bd['branch_name'] ?? '';
        $document->account_type         = $bd['account_type'] ?? '';

        // Fetch country and state names
        $document->{"{$partyAlias}_country"} = optional(DB::table('countries')->where('country_id', $document->{"{$partyAlias}_country_id"})->first())->country_name ?? '';
        $document->{"{$partyAlias}_state"} = optional(DB::table('country_states')->where('state_id', $document->{"{$partyAlias}_state_id"})->first())->state_name ?? '';

        if (!empty($document->{"place_of_supply"})) {
            $document->{"{$partyAlias}_place_of_supply"} = optional(DB::table('country_states')->where('state_id', $document->{"place_of_supply"})->first())->state_name ?? '';
        } else {
            $document->{"{$partyAlias}_place_of_supply"} = '';
        }

        if ($partyTable  == 'clients') {
            $document->client_shipping_country = optional(DB::table('countries')->where('country_id', $document->shipping_country_id)->first())->country_name ?? '';
            $document->client_shipping_state = optional(DB::table('country_states')->where('state_id', $document->shipping_state_id)->first())->state_name ?? '';
        }

        $document->user_country = optional(DB::table('countries')->where('country_id', $document->user_country_id)->first())->country_name ?? '';
        $document->user_state = optional(DB::table('country_states')->where('state_id', $document->user_state_id)->first())->state_name ?? '';




        // Convert logo and signature to base64 if available
        $document->logo_base64 = $document->logo_path && file_exists(public_path($document->logo_path))
            ? 'data:image/png;base64,' . base64_encode(file_get_contents(public_path($document->logo_path))) : '';

        $document->logo_image = $document->logo_path && file_exists(public_path($document->logo_path))
            ? url('/') . "/" . $document->logo_path : '';

        $document->signature_base64 = $document->signature && file_exists(public_path($document->signature))
            ? 'data:image/png;base64,' . base64_encode(file_get_contents(public_path($document->signature))) : '';

        $document->signature_image = $document->signature && file_exists(public_path($document->signature))
            ?   url('/') . "/" . $document->signature : '';

        if ($this->table == 'estimates') {
            $document->total_due = $document->grand_total;
        }


        $document->qr_base64 = '';
        $document->qr_code_image = '';

        if (!empty($document->upi_id)) {

            $note = "Payment|{$document->company_name}|{$document->{$this->numberField}}";

            $upiUrl = "upi://pay?"
                . http_build_query([
                    'pa' => $document->upi_id,
                    'pn' => $document->company_name,
                    'am' => $document->total_due,
                    'cu' => $document->currency_code,
                    'tn' => $note,
                ], '', '&', PHP_QUERY_RFC3986);

            // Detect changes in payment data.
            $payloadHash = hash('sha256', $upiUrl);

            // Reuse the existing path if the saved QR is still valid.
            $savedPath = $document->qr_code_path ?? null;

            $fullPath = $savedPath
                ? public_path($savedPath)
                : null;

            $qrExists = $fullPath && is_file($fullPath);

            $samePayload = ($document->qr_payload_hash ?? '') === $payloadHash;

            if (!$qrExists || !$samePayload) {

                $directory = public_path('qrcodes');

                if (!is_dir($directory)) {
                    mkdir($directory, 0755, true);
                }

                // Stable filename: don't create a random file on every request.
                $fileName = 'upi_qr_'
                    . $this->table . '_'
                    . $document->{$this->idField}
                    . '.png';

                $relativePath = 'qrcodes/' . $fileName;
                $fullPath = public_path($relativePath);

                // Generate only when missing or payment data has changed.
                QrCode::format('png')
                    ->size(100)
                    ->generate($upiUrl, $fullPath);

                // Save the path and payload hash in the document table.
                DB::table($this->table)
                    ->where($this->codeField, $code)
                    ->where('user_id', $userId)
                    ->update([
                        'qr_code_path' => $relativePath,
                        'qr_payload_hash' => $payloadHash,
                    ]);

                $savedPath = $relativePath;
            }

            // Use the saved PNG for both the PDF and regular image URL.
            if (is_file(public_path($savedPath))) {
                $document->qr_code_path = $savedPath;

                $qr_base64 = 'data:image/png;base64,'
                    . base64_encode(file_get_contents(public_path($savedPath)));

                $document->qr_base64 =  '<img src="' . $qr_base64 . '" style="height:54px; width:54px;">';

                $document->qr_code_image = asset($savedPath);
            }
        }




        // Get currency symbol
        $document->currency_symbol = optional(DB::table('currencies')->where('currency_code', $document->currency_code)->first())->currency_symbol ?? '';

        return $document;
    }

    /**
     * Document par dikhane wali bank details (plain values) deta hai.
     *
     * Order:
     *  1. Document ka saved snapshot (bank_details_json) - isme number pehle se plain/decrypted hota hai,
     *     aur bank account badalne par purana document nahi badalta.
     *  2. Snapshot na ho to joined bank_accounts row; account_number ko safely decrypt karta hai
     *     (galat/purani APP_KEY par DecryptException pakad leta hai, plain digits ho to wahi use karta hai).
     *
     * Toggle OFF (show_bank_details != 'Y') ho to null.
     */
    protected function resolveBankDetails($document): ?array
    {
        if (($document->show_bank_details ?? 'N') !== 'Y') {
            return null;
        }

        // 1) Snapshot
        if (!empty($document->bank_details_json)) {
            $snapshot = is_array($document->bank_details_json)
                ? $document->bank_details_json
                : json_decode($document->bank_details_json, true);

            if (is_array($snapshot) && !empty($snapshot['account_number'])) {
                $snapshot['account_number'] = (string) $snapshot['account_number'];
                $snapshot['account_number_last4'] = substr($snapshot['account_number'], -4);
                return $snapshot;
            }
        }

        // 2) Live bank account (join)
        $raw = (string) ($document->account_number ?? '');
        $number = '';

        if ($raw !== '') {
            try {
                $number = Crypt::decryptString($raw);
            } catch (DecryptException $e) {
                if (preg_match('/^[0-9]{6,20}$/', $raw)) {
                    $number = $raw; // purane rows: plain text
                } else {
                    Log::error('Bank account number decrypt failed', [
                        'table'           => $this->table,
                        'bank_account_id' => $document->bank_account_id ?? null,
                    ]);
                }
            }
        }

        if ($number === '' && empty($document->bank_name)) {
            return null;
        }

        return [
            'account_holder_name'  => $document->account_holder_name ?? '',
            'bank_name'            => $document->bank_name ?? '',
            'account_number'       => $number,
            'account_number_last4' => $number !== '' ? substr($number, -4) : ($document->account_number_last4 ?? ''),
            'ifsc_code'            => $document->ifsc_code ?? '',
            'branch_name'          => $document->branch_name ?? '',
            'account_type'         => $document->account_type ?? '',
        ];
    }

    public function generateDynamicItemRows($items, $currencySymbol)
    {
        $rows = '';
        $index = 0;

        foreach ($items as $item) {

            $base = $item->rate * $item->quantity;
            $discount = ($base / 100) * $item->discount;
            $discountText = $discount > 0 ? "{$item->discount}%<br>{$currencySymbol}{$discount}" : '-';

            $tax = (($base - $discount) / 100) * $item->tax;
            $taxText = $tax > 0 ? "{$item->tax}%<br>{$currencySymbol}{$tax}" : '-';

            $taxable = $base - $discount;
            // Initialize
            $cgstPercent = 0;
            $sgstPercent = 0;
            $igstPercent = 0;

            if ($this->same_state) {
                // CGST + SGST
                $cgstPercent = $item->tax / 2;
                $sgstPercent = $item->tax / 2;
                $igstPercent = 0;
            } else {
                // IGST only
                $cgstPercent = 0;
                $sgstPercent = 0;
                $igstPercent = $item->tax;
            }

            // Calculate amounts
            $cgst = ($taxable * $cgstPercent) / 100;
            $sgst = ($taxable * $sgstPercent) / 100;
            $igst = ($taxable * $igstPercent) / 100;

            $cgst_text = $cgst > 0 ? "{$cgstPercent}%<br>{$currencySymbol}{$cgst}" : '-';
            $sgst_text = $sgst > 0 ? "{$sgstPercent}%<br>{$currencySymbol}{$sgst}" : '-';
            $igst_text = $igst > 0 ? "{$igstPercent}%<br>{$currencySymbol}{$igst}" : '-';

            $hsn = $item->hsn ?? '-';
            $item->description = $item->description ?? '';

            $rowBg = ($index % 2 === 0) ? '#ffffff' : '#F9FAFB';

            $rows .= "<tr style='background-color:{$rowBg};'>
            <td style='text-align:left; vertical-align:top; border-bottom:1px solid #E5E7EB; padding:6px 6px; width:28%;'>
                <span style='font-size:9px; font-weight:bold; color:#111827;'>{$item->name}</span>" .
                ($item->description !== '' ? "<br><span style='font-size:7.5px; color:#6B7280; line-height:1.3;'>{$item->description}</span>" : "") . "
            </td>
            <td style='text-align:left; vertical-align:top; border-bottom:1px solid #E5E7EB; padding:6px 6px; width:9%; font-size:8px; color:#374151;'>{$hsn}</td>
            <td style='text-align:right; vertical-align:top; border-bottom:1px solid #E5E7EB; padding:6px 6px; width:6%; font-size:8px; color:#374151;'>{$item->quantity}</td>
            <td style='text-align:right; vertical-align:top; border-bottom:1px solid #E5E7EB; padding:6px 6px; width:9%; font-size:8px; color:#374151;'>{$currencySymbol}{$item->rate}</td>
            <td style='text-align:right; vertical-align:top; border-bottom:1px solid #E5E7EB; padding:6px 6px; width:9%; font-size:8px; color:#374151;'>{$discountText}</td>
            <td style='text-align:right; vertical-align:top; border-bottom:1px solid #E5E7EB; padding:6px 6px; width:9%; font-size:8px; color:#374151;'>{$currencySymbol}{$taxable}</td>
            <td style='text-align:right; vertical-align:top; border-bottom:1px solid #E5E7EB; padding:6px 6px; width:8%; font-size:8px; color:#374151;'>{$cgst_text}</td>
            <td style='text-align:right; vertical-align:top; border-bottom:1px solid #E5E7EB; padding:6px 6px; width:8%; font-size:8px; color:#374151;'>{$sgst_text}</td>
            <td style='text-align:right; vertical-align:top; border-bottom:1px solid #E5E7EB; padding:6px 6px; width:8%; font-size:8px; color:#374151;'>{$igst_text}</td>
            <td style='text-align:right; vertical-align:top; border-bottom:1px solid #E5E7EB; padding:6px 6px; width:10%; font-size:9px; font-weight:bold; color:#111827;'>{$currencySymbol}{$item->amount}</td>
        </tr>";

            $index++;
        }
        return $rows;
    }

    public function getAttribute($name)
    {
        return match ($name) {
            'table' => $this->table,
            'codeField' => $this->codeField,
            'numberField' => $this->numberField,
            'dateField' => $this->dateField,
            'dueField' => $this->dueField,
            'idField' => $this->idField,
            default => null,
        };
    }
}