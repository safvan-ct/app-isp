<?php
namespace App\Repository\Course;

use App\Models\Chapter;

interface ChapterInterface
{
    public function find(int | string $id): ?Chapter;
    public function store(array $data): Chapter;
    public function update(array $data, Chapter $chapter): bool;
    public function status(Chapter | string $chapter): bool;
    public function sort(array $data): void;
    public function hasOnlineLesson(Chapter $chapter): bool;
    public function destroy(Chapter $chapter): bool;
}
