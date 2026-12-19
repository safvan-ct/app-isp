<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HadithChapter extends Model
{
    protected $fillable = [
        'hadith_book_id',
        'source_key',
        'chapter_number',
        'slug',
        'name',
        'hadith_count',
        'sort',
        'is_active',
        'auto_hidden',
    ];

    protected $casts = [
        'chapter_number' => 'string',
        'is_active'      => 'boolean',
        'auto_hidden'    => 'boolean',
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
        return $this->hasMany(HadithChapterTranslation::class)
            ->select('id', 'hadith_chapter_id', 'lang', 'name')
            ->active();
    }

    // --------------------
    // Book
    // --------------------
    public function book(): BelongsTo
    {
        return $this->belongsTo(HadithBook::class, 'hadith_book_id');
    }

    // --------------------
    // Verses
    // --------------------
    public function verses(): HasMany
    {
        return $this->hasMany(HadithVerse::class);
    }
}
