<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HadithCollection extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'priority',
        'is_active',
    ];

    protected $casts = [
        'priority'  => 'integer',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(HadithCollectionTranslation::class)->active();
    }

    public function books(): HasMany
    {
        return $this->hasMany(HadithBook::class);
    }
}
