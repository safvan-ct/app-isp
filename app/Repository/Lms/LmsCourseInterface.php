<?php
namespace App\Repository\Lms;

use App\Models\LmsCourse;
use Illuminate\Support\Collection;

interface LmsCourseInterface
{
    /** For the list: titles, counts and the state of every lesson. */
    public function getList(): Collection;
    /** The chapters and lessons, also those that visitors do not see. */
    public function getOutline(LmsCourse $course): LmsCourse;
    public function store(array $data): LmsCourse;
    public function update(array $data, LmsCourse $course): bool;
    public function status(LmsCourse|string $course): bool;
    public function sort(array $data): void;
    public function getTypes(): array;
    public function getPaginatedCoursesWithFilters(array $filters, int $perPage = 15);
    public function getBySlugWithDetails(string $slug, string $lang): LmsCourse;
}

