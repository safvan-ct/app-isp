<?php
namespace App\Repository\Lms;

use App\Models\LmsCourse;
use App\Models\LmsCourseTranslation;
use App\Models\LmsInstructor;
use Illuminate\Support\Collection;

class LmsCourseTranslationRepository implements LmsCourseTranslationInterface
{
    public function getCourse(int | string $courseId): LmsCourse
    {
        return LmsCourse::with('allTranslations.author')->findOrFail($courseId);
    }

    public function getInstructors(): Collection
    {
        return LmsInstructor::active()->select(['id', 'name'])->get();
    }

    public function store(array $data): LmsCourseTranslation
    {
        $data['status'] = $data['status'] ?? true;

        if (isset($data['key_points']) && ! is_array($data['key_points'])) {
            $data['key_points'] = json_decode($data['key_points'], true) ?? [];
        }

        return LmsCourseTranslation::create($data);
    }

    public function update(array $data, LmsCourseTranslation $translation): bool
    {
        if (isset($data['key_points']) && ! is_array($data['key_points'])) {
            $data['key_points'] = json_decode($data['key_points'], true) ?? [];
        }

        return $translation->update($data);
    }

    public function status(LmsCourseTranslation | string $translation): bool
    {
        if (! $translation instanceof LmsCourseTranslation) {
            $translation = LmsCourseTranslation::findOrFail($translation);
        }

        return $translation->update(['status' => ! $translation->status]);
    }
}
