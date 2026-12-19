<?php
namespace App\Models;

use App\Enums\HadithCollectionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HadithCollection extends Model
{
    protected $fillable = [
        'type',
        'slug',
        'name',
        'writer',
        'has_books',
        'has_chapters',
        'total_hadith',
        'available_hadith',
        'priority',
        'is_active',
        'auto_hidden',
    ];

    protected $casts = [
        'type'             => HadithCollectionType::class,
        'has_books'        => 'boolean',
        'has_chapters'     => 'boolean',
        'total_hadith'     => 'integer',
        'available_hadith' => 'integer',
        'priority'         => 'integer',
        'is_active'        => 'boolean',
        'auto_hidden'      => 'boolean',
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
