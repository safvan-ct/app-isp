<?php
namespace App\Repository\Lms;

use App\Models\LmsLesson;
use Illuminate\Support\Collection;

interface LmsLessonInterface
{
    /** All lessons in the order of the courses, with the state of each language. */
    public function getList(): Collection;
    public function find(int | string $id): ?LmsLesson;
    public function store(array $data): LmsLesson;
    public function update(array $data, LmsLesson $lesson): bool;
    public function status(LmsLesson | string $lesson): bool;
    public function sort(array $data): void;
    public function destroy(LmsLesson $lesson): bool;
    public function getBySlugWithDetails(string $slug, string $lang): LmsLesson;
}
