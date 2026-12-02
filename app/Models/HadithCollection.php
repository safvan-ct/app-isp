<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HadithCollection extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'abbreviation',
        'status',
        'group',
        'life_span',
        'chapter_count',
        'hadith_count',
        'available_hadith_count',
        'sort_order',
        'is_active',
    ];

    public function scopeActive(object $query)
    {
        return $query->where('is_active', 1);
    }

    // --------------------
    // Translations
    // --------------------
    public function getTranslationAttribute()
    {
        return $this->translations->first();
    }

    public function translations()
    {
        return $this->hasMany(HadithCollectionTranslation::class)
            ->select('id', 'hadith_collection_id', 'name', 'writer', 'status', 'group', 'life_span', 'chapter_count', 'hadith_count', 'available_hadith_count', 'description', 'created_by', 'lang')
            ->active();
    }
}
