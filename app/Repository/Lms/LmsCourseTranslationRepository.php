<?php
namespace App\Repository\Lms;

use App\Models\LmsCourse;
use App\Models\LmsCourseTranslation;
use App\Models\LmsInstructor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class LmsCourseTranslationRepository implements LmsCourseTranslationInterface
{
    public function dataTable(int | string $courseId): Builder
    {
        return LmsCourseTranslation::query()
            ->where('course_id', $courseId)
            ->select([
                'id',
                'course_id',
                'lang',
                'title',
                'desc',
                'objectives',
                'key_points',
                'duration',
                'author_id',
                'status',
            ]);
    }

    public function getCourse(int | string $courseId): LmsCourse
    {
        return LmsCourse::findOrFail($courseId);
    }

    public function find(int | string $id): ?LmsCourseTranslation
    {
        return LmsCourseTranslation::find($id);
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
