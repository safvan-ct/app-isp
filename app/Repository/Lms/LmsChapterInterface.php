<?php
namespace App\Repository\Lms;

use App\Models\LmsChapter;

interface LmsChapterInterface
{
    public function find(int | string $id): ?LmsChapter;
    public function store(array $data): LmsChapter;
    public function update(array $data, LmsChapter $chapter): bool;
    public function status(LmsChapter | string $chapter): bool;
    public function sort(array $data): void;
    public function hasOnlineLesson(LmsChapter $chapter): bool;
    public function destroy(LmsChapter $chapter): bool;
}
