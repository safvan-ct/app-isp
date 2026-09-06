<?php
namespace App\Repository\Course;

use App\Enums\CourseType;
use App\Models\Course;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CourseRepository implements CourseInterface
{
    public function dataTable(): Builder
    {
        $locale = app()->getLocale();

        return Course::query()
            ->leftJoin('course_translations', function ($join) use ($locale) {
                $join->on('courses.id', '=', 'course_translations.course_id')
                    ->where('course_translations.lang', '=', $locale);
            })
            ->select([
                'courses.id',
                'courses.slug',
                'courses.type',
                'courses.sort',
                'courses.status',
                'courses.coming_soon',
                'course_translations.title as title',
            ]);
    }

    public function store(array $data): Course
    {
        $data['coming_soon'] = ! empty($data['coming_soon']);
        $data['status']      = $data['status'] ?? true;
        $data['sort']        = (Course::max('sort') ?? 0) + 1;

        return Course::create($data);
    }

    public function update(array $data, Course $course): bool
    {
        if (array_key_exists('coming_soon', $data)) {
            $data['coming_soon'] = ! empty($data['coming_soon']);
        }

        return $course->update($data);
    }

    public function status(Course | string $course): bool
    {
        if (! $course instanceof Course) {
            $course = Course::findOrFail($course);
        }

        return $course->update(['status' => ! $course->status]);
    }

    public function sort(array $data): void
    {
        DB::transaction(function () use ($data) {
            foreach ($data as $item) {
                if (isset($item['id'], $item['sort'])) {
                    Course::where('id', $item['id'])->update(['sort' => $item['sort']]);
                }
            }
        });
    }

    public function getTypes(): array
    {
        return CourseType::cases();
    }

    public function getPaginatedCoursesWithFilters(array $filters, int $perPage = 15)
    {
        $lang   = $filters['translation'] ?? app()->getLocale();
        $active = isset($filters['active']) ? filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN) : true;

        $query = Course::query()
            ->select(['id', 'slug', 'type', 'sort', 'status', 'coming_soon'])
            ->where('status', $active)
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

    public function getBySlugWithDetails(string $slug, string $lang): Course
    {
        $langsToLoad = array_unique([$lang, 'ar']);

        return Course::query()
            ->select(['id', 'slug', 'type', 'sort', 'status', 'coming_soon'])
            ->where('slug', $slug)
            ->where('status', true)
            ->whereHas('translations', function ($q) use ($lang) {
                $q->where('lang', $lang)->where('status', true);
            })
            ->withCount([
                'chapters' => function ($q) {
                    $q->where('status', true);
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
