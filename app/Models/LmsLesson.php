<?php
namespace App\Models;

use App\Enums\LmsLessonState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LmsLesson extends Model
{
    protected $fillable = [
        'chapter_id',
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

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(LmsChapter::class);
    }

    public function getTranslationAttribute()
    {
        return $this->translations->firstWhere('lang', app()->getLocale()) ?? $this->translations->first();
    }

    public function translations(): HasMany
    {
        return $this->hasMany(LmsLessonTranslation::class, 'lesson_id')->active();
    }

    public function allTranslations(): HasMany
    {
        return $this->hasMany(LmsLessonTranslation::class, 'lesson_id');
    }

    public function currentTranslation(): HasOne
    {
        return $this->hasOne(LmsLessonTranslation::class, 'lesson_id')->active();
    }

    public function contents(): HasMany
    {
        return $this->hasMany(LmsLessonContent::class, 'lesson_id')->active();
    }

    public function allContents(): HasMany
    {
        return $this->hasMany(LmsLessonContent::class, 'lesson_id');
    }

    public function currentContent(): HasOne
    {
        return $this->hasOne(LmsLessonContent::class, 'lesson_id')->active();
    }

    public function references(): HasMany
    {
        return $this->hasMany(LmsLessonReference::class, 'lesson_id')->active()->orderBy('sort')->orderBy('id');
    }

    public function allReferences(): HasMany
    {
        return $this->hasMany(LmsLessonReference::class, 'lesson_id')->orderBy('sort')->orderBy('id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(LmsLessonQuestion::class, 'lesson_id')->active()->orderBy('sort')->orderBy('id');
    }

    public function allQuestions(): HasMany
    {
        return $this->hasMany(LmsLessonQuestion::class, 'lesson_id')->orderBy('sort')->orderBy('id');
    }

    /** Needs allTranslations and allContents. */
    public function state(string $lang): LmsLessonState
    {
        $content = $this->allContents->firstWhere('lang', $lang);

        return match (true) {
            ! $content => LmsLessonState::MISSING,
            $content->status && $this->allTranslations->firstWhere('lang', $lang)?->status => LmsLessonState::ONLINE,
            default => LmsLessonState::REVIEW,
        };
    }

    /** Needs allTranslations and allContents. */
    public function isOnline(): bool
    {
        return $this->allContents->contains(fn($content) => $this->state($content->lang) === LmsLessonState::ONLINE);
    }

    /** For the CMS: the English title, or the first one there is. Needs allTranslations. */
    public function displayTitle(): string
    {
        return ($this->allTranslations->firstWhere('lang', 'en') ?? $this->allTranslations->first())?->title ?? $this->slug;
    }

    public function quranReferences(): HasManyThrough
    {
        return $this->hasManyThrough(
            LmsLessonReferenceQuran::class,
            LmsLessonReference::class,
            'lesson_id',
            'lesson_reference_id'
        );
    }

    public function hadithReferences(): HasManyThrough
    {
        return $this->hasManyThrough(
            LmsLessonReferenceHadith::class,
            LmsLessonReference::class,
            'lesson_id',
            'lesson_reference_id'
        );
    }
}


