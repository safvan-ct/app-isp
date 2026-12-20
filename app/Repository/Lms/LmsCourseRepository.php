<?php
namespace App\Repository\Lms;

use App\Enums\LmsCourseType;
use App\Models\LmsCourse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LmsCourseRepository implements LmsCourseInterface
{
    use SavesTitles;

    public function getList(): Collection
    {
        return LmsCourse::with(['allTranslations:id,course_id,lang,title,status', 'lessons' => $this->lessonStates(...)])
            ->withCount('chapters')
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
    }

    public function getOutline(LmsCourse $course): LmsCourse
    {
        return $course->load([
            'allTranslations',
            'chapters.allTranslations',
            'chapters.lessons' => fn($q) => $this->lessonStates($q)->withCount(['allReferences', 'questions']),
        ]);
    }

    /** What LmsLesson::state() needs, without the long texts. */
    private function lessonStates($query)
    {
        return $query->with(['allTranslations:id,lesson_id,lang,title,status', 'allContents:id,lesson_id,lang,status']);
    }

    public function store(array $data): LmsCourse
    {
        // Hidden until staff switch it on: a new course has no lessons yet
        $data['coming_soon'] = ! empty($data['coming_soon']);
        $data['status']      = $data['status'] ?? false;
        $data['sort']        = (LmsCourse::max('sort') ?? 0) + 1;

        return DB::transaction(function () use ($data) {
            $course = LmsCourse::create($data);
            $this->saveTitles($course, $data['titles'] ?? [], true);

            return $course;
        });
    }

    public function update(array $data, LmsCourse $course): bool
    {
        if (array_key_exists('coming_soon', $data)) {
            $data['coming_soon'] = ! empty($data['coming_soon']);
        }

        return DB::transaction(function () use ($data, $course) {
            $this->saveTitles($course, $data['titles'] ?? [], true);

            return $course->update($data);
        });
    }

    public function status(LmsCourse | string $course): bool
    {
        if (! $course instanceof LmsCourse) {
            $course = LmsCourse::findOrFail($course);
        }

        return $course->update(['status' => ! $course->status]);
    }

    public function sort(array $data): void
    {
        DB::transaction(function () use ($data) {
            foreach ($data as $item) {
                if (isset($item['id'], $item['sort'])) {
                    LmsCourse::where('id', $item['id'])->update(['sort' => $item['sort']]);
                }
            }
        });
    }

    public function getTypes(): array
    {
        return LmsCourseType::cases();
    }

    public function getPaginatedCoursesWithFilters(array $filters, int $perPage = 15)
    {
        $lang   = $filters['translation'] ?? app()->getLocale();

        $query = LmsCourse::query()
            ->select(['id', 'slug', 'type', 'sort', 'status', 'coming_soon'])
            ->where('status', true)
            ->whereHas('translations', function ($q) use ($lang) {
                $q->where('lang', $lang)->where('status', true);
            });

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('slug', 'like', '%' . $search . '%')
                    ->orWhereHas('translations', function ($tq) use ($search) {
                        $tq->where('title', 'like', '%' . $search . '%')
                            ->orWhere('desc', 'like', '%' . $search . '%');
                    });
            });
        }

        $langsToLoad = array_unique([$lang, 'ar']);

        $query->with([
            'translations' => function ($q) use ($langsToLoad) {
                $q->select(['id', 'course_id', 'lang', 'title', 'desc', 'duration', 'author_id', 'status'])
                    ->whereIn('lang', $langsToLoad)
                    ->where('status', true)
                    ->with(['author' => function ($aq) {
                        $aq->select(['id', 'name']);
                    }]);
            },
        ]);

        $query->withCount([
            'chapters' => function ($q) {
                $q->where('status', true);
            },
        ]);

        $query->orderBy('sort', 'asc')->orderBy('id', 'asc');

        if (! empty($filters['all'])) {
            return $query->get();
        }

        return $query->cursorPaginate($perPage);
    }

    public function getBySlugWithDetails(string $slug, string $lang): LmsCourse
    {
        $langsToLoad = array_unique([$lang, 'ar']);

        return LmsCourse::query()
            ->select(['id', 'slug', 'type', 'sort', 'status', 'coming_soon'])
            ->where('slug', $slug)
            ->where('status', true)
            ->whereHas('translations', function ($q) use ($lang) {
                $q->where('lang', $lang)->where('status', true);
            })
            ->withCount([
                'chapters' => function ($q) use ($lang) {
                    $q->where('status', true)->whereHas('translations', fn($tq) => $tq->where('lang', $lang));
                },
            ])
            ->with([
                'translations' => function ($q) use ($langsToLoad) {
                    $q->select(['id', 'course_id', 'lang', 'title', 'desc', 'objectives', 'key_points', 'duration', 'author_id', 'status'])
                        ->whereIn('lang', $langsToLoad)
                        ->where('status', true)
                        ->with(['author' => function ($aq) {
                            $aq->select(['id', 'name', 'certification', 'desc']);
                        }]);
                },
                'chapters'     => function ($q) use ($lang) {
                    $q->select(['id', 'course_id', 'slug', 'sort', 'status'])
                        ->where('status', true)
                        ->whereHas('translations', fn($tq) => $tq->where('lang', $lang))
                        ->orderBy('sort', 'asc')
                        ->with([
                            'translations' => function ($tq) use ($lang) {
                                $tq->select(['id', 'chapter_id', 'lang', 'title', 'status'])
                                    ->where('lang', $lang)
                                    ->where('status', true);
                            },
                            'lessons'      => function ($lq) use ($lang) {
                                $lq->select(['id', 'chapter_id', 'slug', 'sort', 'status'])
                                    ->where('status', true)
                                    ->whereHas('translations', fn($tq) => $tq->where('lang', $lang))
                                    ->orderBy('sort', 'asc')
                                    ->with([
                                        'translations' => function ($ltq) use ($lang) {
                                            $ltq->select(['id', 'lesson_id', 'lang', 'title', 'desc', 'status'])
                                                ->where('lang', $lang)
                                                ->where('status', true);
                                        },
                                    ]);
                            },
                        ]);
                },
            ])
            ->firstOrFail();
    }
}
