<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuranVerse extends Model
{
    protected $fillable = [
        'quran_chapter_id',
        'number_in_chapter',
        'text',
        'juz',
        'manzil',
        'ruku',
        'hizb_quarter',
        'sajda',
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
        return $this->hasMany(QuranVerseTranslation::class)
            ->select('id', 'quran_chapter_id', 'quran_verse_id', 'number_in_chapter', 'lang', 'text', 'text_romanized', 'direction', 'is_active')
            ->active();
    }

    /** Also the translations that are switched off. */
    public function allTranslations(): HasMany
    {
        return $this->hasMany(QuranVerseTranslation::class);
    }

    // --------------------
    // Chapter
    // --------------------
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(QuranChapter::class, 'quran_chapter_id');
    }
}
