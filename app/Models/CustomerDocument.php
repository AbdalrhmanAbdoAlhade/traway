<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * مستند محفوظ للعميل (صورة جواز، صورة شخصية، أي مستند تاني).
 *
 * - type = 'passport_photo' أو 'personal_photo' أو 'national_id' أو 'other'
 * - file_path يُخزَّن في disk `private` (لأن المستندات حسّاسة)
 * - التاريخ expires_at يحدد انتهاء الصلاحية (مثلاً للجواز)
 */
class CustomerDocument extends Model
{
    use SoftDeletes;

    public const TYPE_PASSPORT_PHOTO  = 'passport_photo';
    public const TYPE_PERSONAL_PHOTO  = 'personal_photo';
    public const TYPE_NATIONAL_ID     = 'national_id';
    public const TYPE_OTHER           = 'other';

    protected $fillable = [
        'customer_id',
        'type',
        'title',
        'file_path',
        'mime',
        'size_bytes',
        'notes',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_PASSPORT_PHOTO => 'صورة جواز السفر',
            self::TYPE_PERSONAL_PHOTO => 'صورة شخصية',
            self::TYPE_NATIONAL_ID    => 'البطاقة الوطنية',
            self::TYPE_OTHER          => 'مستند آخر',
            default                   => $this->type,
        };
    }

    public function isExpired(): bool
    {
        return $this->expires_at?->isPast() ?? false;
    }
}
