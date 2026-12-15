<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailSequence extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_SENDING = 'sending';
    public const STATUS_SENT    = 'sent';
    public const STATUS_SKIPPED = 'skipped';
    public const STATUS_FAILED  = 'failed';

    protected $table = 'email_sequences';

    protected $guarded = [];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'sent_at'      => 'datetime',
        'opened_at'    => 'datetime',
        'clicked_at'   => 'datetime',
        'open_count'   => 'integer',
        'click_count'  => 'integer',
    ];

    /**
     * Kept for backward compatibility: $type may be a string or a backed enum.
     */
    public function scopeOfType($query, $type)
    {
        $value = $type instanceof \BackedEnum ? $type->value : $type;

        return $query->where('type', $value);
    }
}
