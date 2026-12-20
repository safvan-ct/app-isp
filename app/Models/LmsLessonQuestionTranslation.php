<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LmsLessonQuestionTranslation extends Model
{
    protected $fillable = [
        'lesson_question_id',
        'lang',
        'question',
        'options',
        'explanation',
    ];

    protected $casts = [
        'options' => 'array',
    ];

    public function lessonQuestion(): BelongsTo
    {
        return $this->belongsTo(LmsLessonQuestion::class);
    }
}
