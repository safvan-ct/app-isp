<?php
namespace App\Repository\Course;

use App\Models\Lesson;
use Illuminate\Support\Collection;

interface LessonInterface
{
    /** All lessons in the order of the courses, with the state of each language. */
    public function getList(): Collection;
    public function find(int | string $id): ?Lesson;
    public function store(array $data): Lesson;
    public function update(array $data, Lesson $lesson): bool;
    public function status(Lesson | string $lesson): bool;
    public function sort(array $data): void;
    public function destroy(Lesson $lesson): bool;
    public function getBySlugWithDetails(string $slug, string $lang): Lesson;
}
