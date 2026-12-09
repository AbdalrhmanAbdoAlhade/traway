<?php

namespace App\Models;

use App\Enums\EmployeeRoleType;
use App\Support\HasBilingualAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeRole extends Model
{
    use HasBilingualAttributes;

    protected $fillable = [
        'partner_id',
        'type',
        'name',
        'permissions',
        'is_system',
        'created_by',
    ];

    /**
     * الحقول اللي ثنائية اللغة — الـ trait هيعرفها من هنا.
     */
    protected array $bilingual = ['name'];

    protected function casts(): array
    {
        return [
            'type' => EmployeeRoleType::class,
            'name' => 'array',
            'permissions' => 'array',
            'is_system' => 'boolean',
        ];
    }

    /**
     * Accessor: اسم الدور باللغة الحالية.
     * (للأدمن الـ Resource هيستخدم bilingualRaw() مش ده)
     */
    public function getNameAttribute($value): string
    {
        $name = is_array($value)
            ? $value
            : json_decode($value ?? '{}', true);

        if (! is_array($name)) {
            return '';
        }

        return $name[app()->getLocale()]
            ?? $name['ar']
            ?? $name['en']
            ?? '';
    }

    /**
     * Accessor: الاسم الثنائي اللغة كامل (للتوافق مع الكود القديم).
     */
    public function getLocalizedNameAttribute(): array
    {
        return $this->bilingualRaw('name');
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}