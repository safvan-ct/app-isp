<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A quiz question. Its languages go online together with the same language of the lesson. */
class LmsLessonQuestion extends Model
{
    protected $fillable = [
        'lesson_id',
        'correct_option',
        'sort',
        'status',
    ];

    protected $casts = [
        'correct_option' => 'integer',
        'sort'           => 'integer',
        'status'         => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(LmsLesson::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(LmsLessonQuestionTranslation::class, 'lesson_question_id');
    }
}
