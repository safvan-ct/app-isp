<?php
namespace App\Repository\Course;

use App\Models\Course;
use Illuminate\Support\Collection;

interface CourseInterface
{
    /** For the list: titles, counts and the state of every lesson. */
    public function getList(): Collection;
    /** The chapters and lessons, also those that visitors do not see. */
    public function getOutline(Course $course): Course;
    public function store(array $data): Course;
    public function update(array $data, Course $course): bool;
    public function status(Course|string $course): bool;
    public function sort(array $data): void;
    public function getTypes(): array;
    public function getPaginatedCoursesWithFilters(array $filters, int $perPage = 15);
    public function getBySlugWithDetails(string $slug, string $lang): Course;
}

