<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Kyslik\ColumnSortable\Sortable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, Sortable;

    protected $primaryKey = 'user_id';
    protected $guard_name = 'web';
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'account_id',
        'name',
        'user_name',
        'first_name',
        'last_name',
        'email',
        'google_id',
        'email_verified_at',
        'status',
        'user_type',
        'time_zone',
        'mobile_country_code_id',
        'mobile_no',
        'last_login_datetime',
        'last_login_ip',
        'profile_photo_path',
        'password',

    ];

    public $sortable = [
        'user_id',
        'user_name',
        'first_name',
        'last_name',
        'email',
        'status',
        'user_type',
        'time_zone',
        'mobile_country_code_id',
        'mobile_no',
        'last_login_datetime',
        'last_login_ip',
        'profile_photo_path',
        'password',
        'created_at',
        'updated_at',


    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
        'date_added' => 'datetime',
        'last_update_datetime' => 'datetime',
    ];

    public function getProfilePhotoUrlAttribute()
    {
        if (Storage::disk('public')->exists('uploads/user_profile_image/'  . $this->profile_photo_path)) {
            return asset('uploads/user_profile_image/' . $this->profile_photo_path);
        }

        return asset('uploads/user_profile_image/no-image.png');
    }

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id', 'account_id');
    }

    /**
     * User ke saare invoices.
     * Used by LifecycleService: $user->invoices()->exists()
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(InvoiceModel::class, 'user_id', 'user_id');
    }

    /**
     * Kya user ke paas abhi ek active PAID plan hai?
     * Used by LifecycleService::resolveStage()
     *
     * Rules:
     *  - subscription ka payment_status = 'paid'
     *  - aaj starts_at aur ends_at ke beech (dono inclusive)
     *  - cancelled_at NULL ho
     *  - plan paid ho (price > 0), taaki free/forever plan ko premium na maana jaye
     */
    public function hasPremiumPlan(): bool
    {
        $today = now()->toDateString();

        return DB::table('subscriptions as s')
            ->join('plans as p', 'p.plan_id', '=', 's.plan_id')
            ->where('s.user_id', $this->user_id)
            ->where('s.payment_status', 'paid')
            ->whereNull('s.cancelled_at')
            ->whereDate('s.starts_at', '<=', $today)
            ->whereDate('s.ends_at', '>=', $today)
            ->where('p.price', '>', 0)
            ->exists();
    }
}