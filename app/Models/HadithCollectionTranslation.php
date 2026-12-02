<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HadithCollectionTranslation extends Model
{
    protected $fillable = [
        'hadith_collection_id',
        'lang',
        'name',
        'writer',
        'status',
        'group',
        'life_span',
        'chapter_count',
        'hadith_count',
        'available_hadith_count',
        'description',
        'created_by',
        'is_active',
    ];

    public function scopeActive(object $query)
    {
        return $query->where('is_active', 1);
    }

    public function scopeLang(object $query, $lang = null)
    {
        $lang = $lang ?? app()->getLocale();
        return $query->where('lang', $lang);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
