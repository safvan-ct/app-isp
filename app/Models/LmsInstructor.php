<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LmsInstructor extends Model
{
    protected $fillable = [
        'name',
        'certification',
        'desc',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    public function getAbbreviationAttribute(): ?string
    {
        if (! empty($this->attributes['abbreviation'])) {
            return $this->attributes['abbreviation'];
        }

        if (empty($this->name)) {
            return null;
        }

        $words = preg_split('/[\s\-_]+/', trim($this->name));
        $initials = '';
        foreach ($words as $word) {
            if ($word !== '') {
                $initials .= mb_strtoupper(mb_substr($word, 0, 1));
            }
        }

        return $initials ?: null;
    }

    public function courseTranslations(): HasMany
    {
        return $this->hasMany(LmsCourseTranslation::class, 'author_id');
    }
}
