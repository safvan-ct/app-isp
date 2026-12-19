<?php
namespace App\Services;

use App\Http\Resources\Api\LessonDetailResource;
use App\Repository\Course\LessonInterface;

class LessonService
{
    public function __construct(
        protected LessonInterface $lessonRepository
    ) {}

    public function getLessonBySlug(string $slug, string $lang): LessonDetailResource
    {
        $lesson = $this->lessonRepository->getBySlugWithDetails($slug, $lang);

        return new LessonDetailResource($lesson);
    }
}
