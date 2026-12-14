<?php

namespace App\Models;

use App\Enums\CustomerGender;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * نموذج العميل (للتطبيق الأمامي للعميل — Customer App).
 *
 * - extends Authenticatable حتى يقدر يسجّل دخول عبر Sanctum بـ guard مخصّص.
 * - يحافظ على كل العلاقات الموجودة (bookings, visaRequests, hotelBookings, flightBookings, esimOrders).
 * - العلاقات الجديدة: travelers(), favorites(), notifications(), supportTickets().
 *
 * ملاحظة: العملاء حاليًا لهم guard مخصّص في config/auth.php باسم `customer`.
 */
class Customer extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        // أساسي (موجود)
        'name', 'email', 'phone', 'passport_number', 'nationality', 'status',
        'deletion_requested_at', 'bookings_count', 'total_spent', 'last_activity_at',
        // auth + ملف شخصي (مضاف عبر migration)
        'password', 'email_verified_at', 'last_login_at',
        'locale', 'avatar', 'gender', 'birth_date', 'city', 'country_code',
        'otp_code', 'otp_expires_at', 'fcm_token', 'marketing_consent','passport_number',
'passport_expiry_date',
    ];

    protected $hidden = [
        'password',
        'otp_code',
        'fcm_token',
        'remember_token',
      
    ];

    protected function casts(): array
    {
        return [
            'total_spent'           => 'decimal:2',
            'bookings_count'        => 'integer',
            'deletion_requested_at' => 'datetime',
            'last_activity_at'      => 'datetime',
            'password'              => 'hashed',
            'email_verified_at'     => 'datetime',
            'last_login_at'         => 'datetime',
            'birth_date'            => 'date',
            'otp_expires_at'        => 'datetime',
            'marketing_consent'     => 'boolean',
            'gender'                => CustomerGender::class,
          'passport_expiry_date' => 'date',
        ];
    }

    // ===== علاقات موجودة (لم تُمَس) =====

   public function bookings(): HasMany
{
    return $this->hasMany(Booking::class);
}

public function visaRequests(): HasMany
{
    return $this->hasMany(VisaRequest::class);
}

public function hotelBookings(): HasMany
{
    return $this->hasMany(HotelBooking::class);
}

public function flightBookings(): HasMany
{
    return $this->hasMany(FlightBooking::class);
}

public function esimOrders(): HasMany
{
    return $this->hasMany(EsimOrder::class);
}

    // ===== علاقات جديدة (Customer App) =====

    public function travelers(): HasMany
    {
        return $this->hasMany(CustomerTraveler::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(CustomerNotification::class);
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    /**
     * المستندات المحفوظة للعميل (صورة جواز، صورة شخصية، ...).
     */
    public function documents(): HasMany
    {
        return $this->hasMany(CustomerDocument::class);
    }

    // ===== Helpers =====

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function requestedDeletion(): bool
    {
        return $this->status === 'deletion_requested';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function isEmailVerified(): bool
    {
        return $this->email_verified_at !== null;
    }

    /** OTP صالح الآن؟ */
    public function hasValidOtp(?string $code = null): bool
    {
        if (! $this->otp_code || ! $this->otp_expires_at) {
            return false;
        }
        if ($this->otp_expires_at->isPast()) {
            return false;
        }

        return $code === null || hash_equals($this->otp_code, (string) $code);
    }

    /** عدد الإشعارات غير المقروءة */
    public function unreadNotificationsCount(): int
    {
        return $this->notifications()->whereNull('read_at')->count();
    }

    /** عدد تذاكر الدعم المفتوحة */
    public function openTicketsCount(): int
    {
        return $this->supportTickets()
            ->whereIn('status', ['open', 'pending_agent', 'awaiting_customer', 'reopened'])
            ->count();
    }

    /** إعادة احتساب الإحصائيات من كل خدمات المنصة */
    public function recalculate(): self
    {
        $this->bookings_count = $this->bookings()->count()
            + $this->hotelBookings()->count()
            + $this->flightBookings()->count()
            + $this->visaRequests()->count()
            + $this->esimOrders()->count();

        $this->total_spent = round(
            (float) $this->bookings()->where('status', 'confirmed')->sum('total_amount')
            + (float) $this->hotelBookings()->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])->sum('total_amount')
            + (float) $this->flightBookings()->whereNotIn('status', ['cancelled', 'refunded'])->sum('amount')
            + (float) $this->visaRequests()->sum('amount')
            + (float) $this->esimOrders()->whereNotIn('status', ['refunded'])->sum('amount'),
            2
        );

        $latest = collect([
            $this->bookings()->max('created_at'),
            $this->hotelBookings()->max('created_at'),
            $this->flightBookings()->max('created_at'),
            $this->visaRequests()->max('created_at'),
            $this->esimOrders()->max('created_at'),
        ])->filter()->max();

        $this->last_activity_at = $latest;
        $this->save();

        return $this->fresh();
    }
}
