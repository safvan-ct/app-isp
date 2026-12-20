<?php
namespace App\Models;

use App\Enums\LessonState;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Lesson extends Model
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
        return $this->belongsTo(Chapter::class);
    }

    public function getTranslationAttribute()
    {
        return $this->translations->firstWhere('lang', app()->getLocale()) ?? $this->translations->first();
    }

    public function translations(): HasMany
    {
        return $this->hasMany(LessonTranslation::class)->active();
    }

    public function allTranslations(): HasMany
    {
        return $this->hasMany(LessonTranslation::class);
    }

    public function currentTranslation(): HasOne
    {
        return $this->hasOne(LessonTranslation::class)->active();
    }

    public function contents(): HasMany
    {
        return $this->hasMany(LessonContent::class)->active();
    }

    public function allContents(): HasMany
    {
        return $this->hasMany(LessonContent::class);
    }

    public function currentContent(): HasOne
    {
        return $this->hasOne(LessonContent::class)->active();
    }

    public function references(): HasMany
    {
        return $this->hasMany(LessonReference::class)->active()->orderBy('sort')->orderBy('id');
    }

    public function allReferences(): HasMany
    {
        return $this->hasMany(LessonReference::class)->orderBy('sort')->orderBy('id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(LessonQuestion::class)->active()->orderBy('sort')->orderBy('id');
    }

    public function allQuestions(): HasMany
    {
        return $this->hasMany(LessonQuestion::class)->orderBy('sort')->orderBy('id');
    }

    /** Needs allTranslations and allContents. */
    public function state(string $lang): LessonState
    {
        $content = $this->allContents->firstWhere('lang', $lang);

        return match (true) {
            ! $content => LessonState::MISSING,
            $content->status && $this->allTranslations->firstWhere('lang', $lang)?->status => LessonState::ONLINE,
            default => LessonState::REVIEW,
        };
    }

    /** Needs allTranslations and allContents. */
    public function isOnline(): bool
    {
        return $this->allContents->contains(fn($content) => $this->state($content->lang) === LessonState::ONLINE);
    }

    /** For the CMS: the English title, or the first one there is. Needs allTranslations. */
    public function displayTitle(): string
    {
        return ($this->allTranslations->firstWhere('lang', 'en') ?? $this->allTranslations->first())?->title ?? $this->slug;
    }

    public function quranReferences(): HasManyThrough
    {
        return $this->hasManyThrough(
            LessonReferenceQuran::class,
            LessonReference::class,
            'lesson_id',
            'lesson_reference_id'
        );
    }

    public function hadithReferences(): HasManyThrough
    {
        return $this->hasManyThrough(
            LessonReferenceHadith::class,
            LessonReference::class,
            'lesson_id',
            'lesson_reference_id'
        );
    }
}


