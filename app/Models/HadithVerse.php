<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HadithVerse extends Model
{
    protected $fillable = [
        'hadith_book_id',
        'hadith_chapter_id',
        'chapter_number',
        'hadith_number',
        'heading',
        'text',
        'volume',
        'status',
        'is_active',
    ];

    protected $casts = [
        'chapter_number' => 'string',
        'is_active'      => 'boolean',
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
        return $this->hasMany(HadithVerseTranslation::class)
            ->select('id', 'hadith_verse_id', 'narrator', 'heading', 'text')
            ->active();
    }

    // --------------------
    // Chapter
    // --------------------
    public function chapter(): BelongsTo
    {
        return $this->belongsTo(HadithChapter::class, 'hadith_chapter_id');
    }

    // --------------------
    // Book
    // --------------------
    public function book(): BelongsTo
    {
        return $this->belongsTo(HadithBook::class, 'hadith_book_id');
    }
}
