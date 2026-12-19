<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Lang;

class HadithVerse extends Model
{
    protected $fillable = [
        'hadith_book_id',
        'hadith_chapter_id',
        'source_key',
        'chapter_number',
        'hadith_number',
        'heading',
        'text',
        'volume',
        'status',
        'graded_by',
        'sort',
        'is_active',
    ];

    protected $casts = [
        'chapter_number' => 'string',
        'hadith_number'  => 'string',
        'is_active'      => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /** Not inside a chapter that is switched off. A hadith without chapter counts as visible. */
    public function scopeInVisibleChapter($query)
    {
        return $query->where(fn($q) => $q->whereNull('hadith_chapter_id')->orWhereHas('chapter', fn($q) => $q->active()));
    }

    /** The grading in the language of the page, or as the source writes it. */
    public function gradingLabel(): string
    {
        $key = 'app.' . strtolower((string) $this->status);

        return Lang::has($key) ? __($key) : (string) $this->status;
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
            ->select('id', 'hadith_verse_id', 'lang', 'narrator', 'heading', 'text')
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
