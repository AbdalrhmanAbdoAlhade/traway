<?php

namespace App\Models;
use App\Support\HasTranslatableColumns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompanyProfile extends Model
{
    use HasTranslatableColumns;

    protected $fillable = [
        'partner_id', 'logo_path', 'license_number', 'phone', 'email',
        'address', 'about', 'about_ar', 'about_en', 'bank_name', 'account_name', 'iban', 'currency',
    ];

    protected array $bilingualMaps = [
        'about' => ['ar' => 'about_ar', 'en' => 'about_en'],
    ];

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CompanyDocument::class);
    }
}
