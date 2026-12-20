<?php
namespace App\Repository\Course;

use App\Models\Lesson;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LessonRepository implements LessonInterface
{
    use SavesTitles;

    public function getList(): Collection
    {
        return Lesson::query()
            ->join('chapters', 'lessons.chapter_id', '=', 'chapters.id')
            ->join('courses', 'chapters.course_id', '=', 'courses.id')
            ->select('lessons.*')
            ->with([
                'chapter.allTranslations',
                'chapter.course.allTranslations:id,course_id,lang,title,status',
                'allTranslations:id,lesson_id,lang,title,status',
                'allContents:id,lesson_id,lang,status',
            ])
            ->withCount(['allReferences', 'questions'])
            ->orderBy('courses.sort')->orderBy('courses.id')
            ->orderBy('chapters.sort')->orderBy('chapters.id')
            ->orderBy('lessons.sort')->orderBy('lessons.id')
            ->get();
    }

    public function find(int | string $id): ?Lesson
    {
        return Lesson::find($id);
    }

    public function store(array $data): Lesson
    {
        $data['status'] = $data['status'] ?? true;
        $maxSort        = Lesson::where('chapter_id', $data['chapter_id'])->max('sort') ?? 0;
        $data['sort']   = $maxSort + 1;

        return DB::transaction(function () use ($data) {
            $lesson = Lesson::create($data);
            $this->saveTitles($lesson, $data['titles'] ?? [], false);

            return $lesson;
        });
    }

    public function update(array $data, Lesson $lesson): bool
    {
        return DB::transaction(function () use ($data, $lesson) {
            $this->saveTitles($lesson, $data['titles'] ?? [], false);

            return $lesson->update($data);
        });
    }

    public function status(Lesson | string $lesson): bool
    {
        if (! $lesson instanceof Lesson) {
            $lesson = Lesson::findOrFail($lesson);
        }

        return $lesson->update(['status' => ! $lesson->status]);
    }

    public function sort(array $data): void
    {
        DB::transaction(function () use ($data) {
            foreach ($data as $item) {
                if (isset($item['id'], $item['sort'])) {
                    Lesson::where('id', $item['id'])->update(['sort' => $item['sort']]);
                }
            }
        });
    }

    public function destroy(Lesson $lesson): bool
    {
        return $lesson->delete();
    }

    public function getBySlugWithDetails(string $slug, string $lang): Lesson
    {
        return Lesson::query()
            ->select(['id', 'chapter_id', 'slug', 'sort', 'status'])
            ->where('slug', $slug)
            ->where('status', true)
            ->whereHas('translations', function ($q) use ($lang) {
                $q->where('lang', $lang)->where('status', true);
            })
            ->with([
                'translations' => function ($q) use ($lang) {
                    $q->select(['id', 'lesson_id', 'lang', 'title', 'desc', 'status'])
                        ->where('lang', $lang)
                        ->where('status', true);
                },
                'contents'     => function ($q) use ($lang) {
                    $q->select(['id', 'lesson_id', 'lang', 'notes', 'key_notes', 'status'])
                        ->where('lang', $lang)
                        ->where('status', true);
                },
                'chapter'      => function ($q) use ($lang) {
                    $q->select(['id', 'course_id', 'slug', 'sort', 'status'])
                        ->where('status', true)
                        ->with([
                            'translations' => function ($tq) use ($lang) {
                                $tq->select(['id', 'chapter_id', 'lang', 'title', 'status'])
                                    ->where('lang', $lang)
                                    ->where('status', true);
                            },
                            'course'       => function ($cq) use ($lang) {
                                $cq->select(['id', 'slug', 'type', 'status'])
                                    ->where('status', true)
                                    ->with([
                                        'translations' => function ($ctq) use ($lang) {
                                            $ctq->select(['id', 'course_id', 'lang', 'title', 'status'])
                                                ->where('lang', $lang)
                                                ->where('status', true);
                                        },
                                    ]);
                            },
                        ]);
                },
                'references'   => function ($q) use ($lang) {
                    $q->select(['id', 'lesson_id', 'title', 'simplified', 'translations', 'status'])
                        ->where('status', true)
                        ->with([
                            'quranReferences'  => function ($qq) {
                                $qq->select(['id', 'lesson_reference_id', 'surah_id', 'verse_no', 'status'])
                                    ->where('status', true);
                            },
                            'hadithReferences' => function ($hq) use ($lang) {
                                $hq->select(['id', 'lesson_reference_id', 'hadith_verse_id', 'verse_no', 'status'])
                                    ->where('status', true)
                                    ->with([
                                        'hadithVerse' => function ($hvq) use ($lang) {
                                            $hvq->select(['id', 'hadith_book_id', 'hadith_number', 'is_active'])
                                                ->where('is_active', 1)
                                                ->with([
                                                    'book' => function ($bq) use ($lang) {
                                                        $bq->select(['id', 'slug', 'name', 'is_active'])
                                                            ->where('is_active', 1)
                                                            ->with([
                                                                'translations' => function ($btq) use ($lang) {
                                                                    $btq->select(['id', 'hadith_book_id', 'lang', 'name', 'is_active'])
                                                                        ->where('lang', $lang)
                                                                        ->where('is_active', true);
                                                                },
                                                            ]);
                                                    },
                                                ]);
                                        },
                                    ]);
                            },
                        ]);
                },
            ])
            ->firstOrFail();
    }
}

