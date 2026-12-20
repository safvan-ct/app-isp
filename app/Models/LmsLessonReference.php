<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LmsLessonReference extends Model
{
    protected $fillable = [
        'lesson_id',
        'title',
        'simplified',
        'translations',
        'sort',
        'source_url',
        'status',
    ];

    protected $casts = [
        'translations' => 'array',
        'status'       => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(LmsLesson::class);
    }

    /** Title and explanation in a language; the title falls back to the first one. */
    public function textIn(string $lang): array
    {
        $text = collect($this->translations)->firstWhere('lang', $lang) ?? [];

        return ['title' => $text['title'] ?? $this->title, 'text' => $text['text'] ?? null];
    }

    public function quranReferences(): HasMany
    {
        return $this->hasMany(LmsLessonReferenceQuran::class, 'lesson_reference_id')->active();
    }

    public function allQuranReferences(): HasMany
    {
        return $this->hasMany(LmsLessonReferenceQuran::class, 'lesson_reference_id');
    }

    public function hadithReferences(): HasMany
    {
        return $this->hasMany(LmsLessonReferenceHadith::class, 'lesson_reference_id')->active();
    }

    public function allHadithReferences(): HasMany
    {
        return $this->hasMany(LmsLessonReferenceHadith::class, 'lesson_reference_id');
    }
}

