<?php

namespace App\Models;

use Database\Factories\YarnQualityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class YarnQuality extends Model
{
    /** @use HasFactory<YarnQualityFactory> */
    use HasFactory;

    protected $fillable = ['sku', 'name', 'name_key', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function businessEntries(): HasMany
    {
        return $this->hasMany(BusinessEntry::class, 'quality_code', 'sku');
    }
}
