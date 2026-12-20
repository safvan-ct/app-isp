<?php
namespace App\Repository\Course;

use App\Models\Chapter;
use Illuminate\Support\Facades\DB;

class ChapterRepository implements ChapterInterface
{
    use SavesTitles;

    public function find(int | string $id): ?Chapter
    {
        return Chapter::find($id);
    }

    public function store(array $data): Chapter
    {
        $data['status'] = $data['status'] ?? true;
        $maxSort        = Chapter::where('course_id', $data['course_id'])->max('sort') ?? 0;
        $data['sort']   = $maxSort + 1;

        return DB::transaction(function () use ($data) {
            $chapter = Chapter::create($data);
            $this->saveTitles($chapter, $data['titles'] ?? [], true);

            return $chapter;
        });
    }

    public function update(array $data, Chapter $chapter): bool
    {
        return DB::transaction(function () use ($data, $chapter) {
            $this->saveTitles($chapter, $data['titles'] ?? [], true);

            return $chapter->update($data);
        });
    }

    public function status(Chapter | string $chapter): bool
    {
        if (! $chapter instanceof Chapter) {
            $chapter = Chapter::findOrFail($chapter);
        }

        return $chapter->update(['status' => ! $chapter->status]);
    }

    public function sort(array $data): void
    {
        DB::transaction(function () use ($data) {
            foreach ($data as $item) {
                if (isset($item['id'], $item['sort'])) {
                    Chapter::where('id', $item['id'])->update(['sort' => $item['sort']]);
                }
            }
        });
    }

    public function hasOnlineLesson(Chapter $chapter): bool
    {
        return $chapter->lessons()->with(['allTranslations', 'allContents'])->get()->contains(fn($lesson) => $lesson->isOnline());
    }

    /** Its lessons go with it. */
    public function destroy(Chapter $chapter): bool
    {
        return $chapter->delete();
    }
}
