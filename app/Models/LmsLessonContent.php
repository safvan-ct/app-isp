<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsLessonContent extends Model
{
    protected $fillable = [
        'lesson_id',
        'lang',
        'notes',
        'key_notes',
        'video_url',
        'audio_url',
        'origin',
        'status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'key_notes'   => 'array',
        'status'      => 'boolean',
        'reviewed_at' => 'datetime',
    ];

    public const ORIGIN_STAFF  = 'staff';
    public const ORIGIN_CLAUDE = 'claude';

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withTrashed();
    }

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function scopeLang($query, ?string $lang = null)
    {
        $lang = $lang ?? app()->getLocale();
        return $query->where('lang', $lang);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(LmsLesson::class);
    }
}
