<?php
namespace App\Repository\Course;

use App\Models\Chapter;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LessonRepository implements LessonInterface
{
    public function dataTable(?int $chapterId = null): Builder
    {
        $locale = app()->getLocale();

        return Lesson::query()
            ->when($chapterId, fn($q) => $q->where('lessons.chapter_id', $chapterId))
            ->leftJoin('chapters', 'lessons.chapter_id', '=', 'chapters.id')
            ->leftJoin('chapter_translations', function ($join) use ($locale) {
                $join->on('chapters.id', '=', 'chapter_translations.chapter_id')
                    ->where('chapter_translations.lang', '=', $locale);
            })
            ->leftJoin('courses', 'chapters.course_id', '=', 'courses.id')
            ->leftJoin('course_translations', function ($join) use ($locale) {
                $join->on('courses.id', '=', 'course_translations.course_id')
                    ->where('course_translations.lang', '=', $locale);
            })
            ->leftJoin('lesson_translations', function ($join) use ($locale) {
                $join->on('lessons.id', '=', 'lesson_translations.lesson_id')
                    ->where('lesson_translations.lang', '=', $locale);
            })
            ->select([
                'lessons.id',
                'lessons.chapter_id',
                'lessons.slug',
                'lessons.sort',
                'lessons.status',
                'lesson_translations.title as title',
                'chapter_translations.title as chapter_title',
                'chapters.slug as chapter_slug',
                'course_translations.title as course_title',
                'courses.slug as course_slug',
            ]);
    }

    public function getChapter(int | string $chapterId): Chapter
    {
        return Chapter::with('course')->findOrFail($chapterId);
    }

    public function getChapters(): Collection
    {
        $locale = app()->getLocale();

        return Chapter::query()
            ->leftJoin('courses', 'chapters.course_id', '=', 'courses.id')
            ->leftJoin('course_translations', function ($join) use ($locale) {
                $join->on('courses.id', '=', 'course_translations.course_id')
                    ->where('course_translations.lang', '=', $locale);
            })
            ->leftJoin('chapter_translations', function ($join) use ($locale) {
                $join->on('chapters.id', '=', 'chapter_translations.chapter_id')
                    ->where('chapter_translations.lang', '=', $locale);
            })
            ->select([
                'chapters.id',
                'chapters.slug',
                'chapter_translations.title as title',
                'courses.slug as course_slug',
                'course_translations.title as course_title',
            ])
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

        return Lesson::create($data);
    }

    public function update(array $data, Lesson $lesson): bool
    {
        return $lesson->update($data);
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

