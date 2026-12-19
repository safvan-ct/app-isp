<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HadithBookTranslation extends Model
{
    protected $fillable = [
        'hadith_book_id',
        'lang',
        'name',
        'name_romanized',
        'writer',
        'writer_romanized',
        'status_romanized',
        'group_romanized',
        'life_span_romanized',
        'chapter_count_romanized',
        'hadith_count_romanized',
        'description',
        'created_by',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeLang($query, ?string $lang = null)
    {
        $lang = $lang ?? app()->getLocale();
        return $query->where('lang', $lang);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
