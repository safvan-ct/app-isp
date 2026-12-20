<?php
namespace App\Repository\Lms;

use App\Models\LmsChapter;
use Illuminate\Support\Facades\DB;

class LmsChapterRepository implements LmsChapterInterface
{
    use SavesTitles;

    public function find(int | string $id): ?LmsChapter
    {
        return LmsChapter::find($id);
    }

    public function store(array $data): LmsChapter
    {
        $data['status'] = $data['status'] ?? true;
        $maxSort        = LmsChapter::where('course_id', $data['course_id'])->max('sort') ?? 0;
        $data['sort']   = $maxSort + 1;

        return DB::transaction(function () use ($data) {
            $chapter = LmsChapter::create($data);
            $this->saveTitles($chapter, $data['titles'] ?? [], true);

            return $chapter;
        });
    }

    public function update(array $data, LmsChapter $chapter): bool
    {
        return DB::transaction(function () use ($data, $chapter) {
            $this->saveTitles($chapter, $data['titles'] ?? [], true);

            return $chapter->update($data);
        });
    }

    public function status(LmsChapter | string $chapter): bool
    {
        if (! $chapter instanceof LmsChapter) {
            $chapter = LmsChapter::findOrFail($chapter);
        }

        return $chapter->update(['status' => ! $chapter->status]);
    }

    public function sort(array $data): void
    {
        DB::transaction(function () use ($data) {
            foreach ($data as $item) {
                if (isset($item['id'], $item['sort'])) {
                    LmsChapter::where('id', $item['id'])->update(['sort' => $item['sort']]);
                }
            }
        });
    }

    public function hasOnlineLesson(LmsChapter $chapter): bool
    {
        return $chapter->lessons()->with(['allTranslations', 'allContents'])->get()->contains(fn($lesson) => $lesson->isOnline());
    }

    /** Its lessons go with it. */
    public function destroy(LmsChapter $chapter): bool
    {
        return $chapter->delete();
    }
}
