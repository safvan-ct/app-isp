<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A part of a collection, such as "Revelation" in Sahih al-Bukhari. */
class HadithBook extends Model
{
    protected $fillable = [
        'hadith_collection_id',
        'number',
        'slug',
        'name',
        'hadith_start',
        'hadith_end',
        'chapter_count',
        'hadith_count',
        'priority',
        'is_active',
        'auto_hidden',
    ];

    protected $casts = [
        'is_active'   => 'boolean',
        'auto_hidden' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(HadithCollection::class, 'hadith_collection_id');
    }

    /** With the collection in front, because many collections have a "Belief" or an "Introduction". */
    public function displayName(): string
    {
        return "{$this->collection->name}: {$this->name}";
    }

    /** For visitors: the number of the source, or what is imported here when the source does not say. */
    public function hadithTotal(): ?int
    {
        return $this->hadith_count ?? ($this->imported_hadith_count ?: null);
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
        return $this->hasMany(HadithBookTranslation::class)
            ->select('id', 'hadith_book_id', 'lang', 'name')
            ->active();
    }

    // --------------------
    // Chapters
    // --------------------
    public function chapters(): HasMany
    {
        return $this->hasMany(HadithChapter::class);
    }

    // --------------------
    // Verses
    // --------------------
    public function verses(): HasMany
    {
        return $this->hasMany(HadithVerse::class);
    }
}
