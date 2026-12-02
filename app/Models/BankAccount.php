<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class BankAccount extends Model
{
    protected $table = 'bank_accounts';
    protected $primaryKey = 'bank_account_id';

    public $timestamps = true;

    protected $fillable = [
        'user_id',
        'account_holder_name',
        'bank_name',
        'account_number',
        'account_number_last4',
        'ifsc_code',
        'branch_name',
        'account_type',
        'is_default',
        'status',
    ];

    protected $hidden = [
        'account_number', // list/API response me kabhi full number nahi jayega
    ];

    protected $casts = [
        'account_number' => 'encrypted',
        'is_default'     => 'boolean',
        'status'         => 'boolean',
    ];

    protected $appends = ['masked_account_number'];

    /* ---------- Boot ---------- */

    protected static function booted(): void
    {
        static::saving(function (BankAccount $bank) {
            // account_number set/change hone par last4 auto-sync
            if ($bank->isDirty('account_number')) {
                $bank->account_number_last4 = substr((string) $bank->account_number, -4);
            }

            if ($bank->isDirty('ifsc_code')) {
                $bank->ifsc_code = strtoupper(trim($bank->ifsc_code));
            }
        });

        // Pehla active account automatically default
        static::created(function (BankAccount $bank) {
            $hasDefault = static::where('user_id', $bank->user_id)
                ->where('status', 1)
                ->where('is_default', 1)
                ->exists();

            if (! $hasDefault && $bank->status) {
                $bank->makeDefault();
            }
        });
    }

    /* ---------- Relations ---------- */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /* ---------- Scopes ---------- */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 1);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeDefault(Builder $query): Builder
    {
        return $query->where('is_default', 1);
    }

    /* ---------- Accessors ---------- */

    public function getMaskedAccountNumberAttribute(): string
    {
        return 'XXXXXX' . $this->account_number_last4;
    }

    /* ---------- Helpers ---------- */

    public function makeDefault(): void
    {
        DB::transaction(function () {
            static::where('user_id', $this->user_id)->update(['is_default' => 0]);
            $this->update(['is_default' => 1]);
        });
    }

    /**
     * Invoice ke bank_details_json ke liye snapshot
     */
    public function toSnapshot(): array
    {
        return [
            'account_holder_name' => $this->account_holder_name,
            'bank_name'           => $this->bank_name,
            'account_number'      => $this->account_number, // decrypted
            'ifsc_code'           => $this->ifsc_code,
            'branch_name'         => $this->branch_name,
            'account_type'        => $this->account_type,
        ];
    }
}