<?php

namespace App\Models;

use App\Enums\EmployeeRoleType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeRole extends Model
{
    protected $fillable = [
        'partner_id',
        'type',
        'name',
        'permissions',
        'is_system',
        'created_by',
    ];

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
     * Return role name according to current application locale.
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
     * Get original bilingual role name.
     */
    public function getLocalizedNameAttribute(): array
    {
        $name = $this->getRawOriginal('name');

        if (is_string($name)) {
            $name = json_decode($name, true);
        }

        return is_array($name) ? $name : [];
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