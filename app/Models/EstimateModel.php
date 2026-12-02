<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Kyslik\ColumnSortable\Sortable;


class EstimateModel extends Model
{
    use HasFactory;
    use Sortable;
    protected $table = 'estimates';

    // The primary key associated with the table.
    protected $primaryKey = 'estimate_id';
    public $timestamps = true;

    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    // The attributes that are mass assignable.
    protected $fillable = [
        'user_id',
        'client_id',
        'estimate_code',
        'estimate_number',
        'invoice_number',
        'invoice_code',
        'share_token',
        'public_link_expires_at',
        'issue_date',
        'expiry_date',
        'status',
        'sub_total',
        'total_tax',
        'total_tax_percent',
        'taxable_value',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'is_sent',
        'total_discount',
        'grand_total',
        'round_off',
        'notes',
        'terms',
        'display_shipping_status',
        'currency_code',
        'sent_at',
        'item_json',
        'template_id',
        'upi_id',

        // Bank transfer details
        'bank_account_id',
        'show_bank_details',
        'bank_details_json',
    ];

    // NOTE: bank_details_json par cast nahi lagaya, kyunki controller me json_encode
    // karke string save hoti hai (item_json ki tarah). Cast lagane se double-encode hoga.

    public $sortable = [
        'user_id',
        'client_id',
        'estimate_code',
        'estimate_number',
        'issue_date',
        'expiry_date',
        'status',
        'sub_total',
        'total_tax',
        'total_discount',
        'grand_total',
        'notes',
        'terms',
        'currency_code',
        'sent_at',
        'item_json',
        'template_id',

    ];

    /* ---------- Bank transfer details ---------- */

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class, 'bank_account_id', 'bank_account_id');
    }

    /**
     * Estimate par dikhane wali bank details (snapshot) array me.
     * Use: $estimate->bank_details  (null agar toggle OFF ho)
     */
    public function getBankDetailsAttribute(): ?array
    {
        if ($this->show_bank_details !== 'Y' || empty($this->bank_details_json)) {
            return null;
        }

        $data = is_array($this->bank_details_json)
            ? $this->bank_details_json
            : json_decode($this->bank_details_json, true);

        return is_array($data) ? $data : null;
    }
}