<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LmsChapter extends Model
{
    protected $fillable = [
        'course_id',
        'slug',
        'sort',
        'status',
    ];

    protected $casts = [
        'sort'   => 'integer',
        'status' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(LmsCourse::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(LmsLesson::class, 'chapter_id')->orderBy('sort');
    }

    public function getTranslationAttribute()
    {
        return $this->translations->firstWhere('lang', app()->getLocale()) ?? $this->translations->first();
    }

    public function translations(): HasMany
    {
        return $this->hasMany(LmsChapterTranslation::class, 'chapter_id')->active();
    }

    public function allTranslations(): HasMany
    {
        return $this->hasMany(LmsChapterTranslation::class, 'chapter_id');
    }

    /** For the CMS: the English title, or the first one there is. Needs allTranslations. */
    public function displayTitle(): string
    {
        return ($this->allTranslations->firstWhere('lang', 'en') ?? $this->allTranslations->first())?->title ?? $this->slug;
    }

    public function currentTranslation(): HasOne
    {
        return $this->hasOne(LmsChapterTranslation::class, 'chapter_id')->active();
    }
}
