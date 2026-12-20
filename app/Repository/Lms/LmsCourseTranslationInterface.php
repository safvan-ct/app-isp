<?php
namespace App\Repository\Lms;

use App\Models\LmsCourse;
use App\Models\LmsCourseTranslation;
use Illuminate\Support\Collection;

interface LmsCourseTranslationInterface
{
    public function getCourse(int|string $courseId): LmsCourse;
    public function getInstructors(): Collection;
    public function store(array $data): LmsCourseTranslation;
    public function update(array $data, LmsCourseTranslation $translation): bool;
    public function status(LmsCourseTranslation|string $translation): bool;
}
