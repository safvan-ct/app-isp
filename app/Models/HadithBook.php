<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HadithBook extends Model
{
    protected $fillable = [
        'hadith_collection_id',
        'name',
        'slug',
        'abbreviation',
        'writer',
        'status',
        'group',
        'life_span',
        'chapter_count',
        'hadith_count',
        'priority',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(HadithCollection::class, 'hadith_collection_id');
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
            ->select('id', 'hadith_book_id', 'name', 'writer')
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
