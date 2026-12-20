<?php
namespace App\Models;

use App\Enums\CourseType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Course extends Model
{
    protected $fillable = [
        'slug',
        'type',
        'sort',
        'status',
        'coming_soon',
    ];

    protected $casts = [
        'type'        => CourseType::class,
        'sort'        => 'integer',
        'status'      => 'boolean',
        'coming_soon' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function getTranslationAttribute()
    {
        return $this->translations->firstWhere('lang', app()->getLocale()) ?? $this->translations->first();
    }

    public function translations(): HasMany
    {
        return $this->hasMany(CourseTranslation::class)->active();
    }

    public function allTranslations(): HasMany
    {
        return $this->hasMany(CourseTranslation::class);
    }

    /** For the CMS: the English title, or the first one there is. Needs allTranslations. */
    public function displayTitle(): string
    {
        return ($this->allTranslations->firstWhere('lang', 'en') ?? $this->allTranslations->first())?->title ?? $this->slug;
    }

    public function currentTranslation(): HasOne
    {
        return $this->hasOne(CourseTranslation::class)->active();
    }

    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(Lesson::class, Chapter::class);
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)->orderBy('sort');
    }
}
