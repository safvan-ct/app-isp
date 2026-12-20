<?php
namespace App\Repository\Lms;

use App\Models\LmsCourse;
use App\Models\LmsCourseTranslation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

interface LmsCourseTranslationInterface
{
    public function dataTable(int|string $courseId): Builder;
    public function getCourse(int|string $courseId): LmsCourse;
    public function find(int|string $id): ?LmsCourseTranslation;
    public function getInstructors(): Collection;
    public function store(array $data): LmsCourseTranslation;
    public function update(array $data, LmsCourseTranslation $translation): bool;
    public function status(LmsCourseTranslation|string $translation): bool;
}
