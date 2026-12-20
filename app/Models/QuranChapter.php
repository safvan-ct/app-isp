<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuranChapter extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'revelation',
        'no_of_verses',
        'juz',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // --------------------
    // Translations
    // --------------------
    public function getTranslationAttribute()
    {
        return $this->translations->first();
    }

    public function translations(): HasMany
    {
        return $this->hasMany(QuranChapterTranslation::class)
            ->select('id', 'quran_chapter_id', 'lang', 'name', 'name_tr', 'revelation_romanized', 'no_of_verses_romanized', 'juz_romanized', 'direction', 'is_active')
            ->active();
    }

    /** For the CMS, such as "Al-Baqara" */
    public function displayName(): string
    {
        return $this->translations->firstWhere('lang', 'en')?->name ?? $this->name;
    }

    // --------------------
    // Verses
    // --------------------
    public function verses(): HasMany
    {
        return $this->hasMany(QuranVerse::class);
    }
}
