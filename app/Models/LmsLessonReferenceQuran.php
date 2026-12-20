<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsLessonReferenceQuran extends Model
{
    protected $table = 'lms_lesson_reference_quran';

    protected $fillable = [
        'lesson_reference_id',
        'surah_id',
        'verse_no',
        'verse_to',
        'status',
    ];

    protected $casts = [
        'verse_no' => 'integer',
        'verse_to' => 'integer',
        'status'   => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    /** Such as "2:255" or "2:255-257" */
    public function address(): string
    {
        return "{$this->surah_id}:{$this->verse_no}" . ($this->verse_to ? "-{$this->verse_to}" : '');
    }

    public function reference(): BelongsTo
    {
        return $this->belongsTo(LmsLessonReference::class, 'lesson_reference_id');
    }

    public function surah(): BelongsTo
    {
        return $this->belongsTo(QuranChapter::class, 'surah_id');
    }
}

