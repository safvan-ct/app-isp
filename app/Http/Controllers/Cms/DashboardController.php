<?php
namespace App\Http\Controllers\Cms;

use App\Enums\ImportStatus;
use App\Http\Controllers\Controller;
use App\Models\LmsChapter;
use App\Models\LmsCourse;
use App\Models\HadithBook;
use App\Models\HadithChapter;
use App\Models\HadithCollection;
use App\Models\HadithVerse;
use App\Models\LmsLesson;
use App\Models\QuranChapter;
use App\Models\QuranVerse;
use App\Models\QuranVerseTranslation;
use App\Models\User;
use App\Repository\ImportLog\ImportLogInterface;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected ImportLogInterface $importLogRepository
    ) {}

    /** Only what the person may open is counted and shown. */
    public function index(): View
    {
        return view('cms.dashboard', [
            'groups' => array_filter([
                'Quran'   => $this->quran(),
                'Hadith'  => $this->hadith(),
                'Courses' => $this->courses(),
                'Imports' => $this->imports(),
                'People'  => $this->people(),
            ]),
        ]);
    }

    private function quran(): array
    {
        $cards = [];

        if (Gate::allows('view quran-chapters')) {
            $cards[] = $this->visibleCard('Chapters', 'ti-book', 'primary', QuranChapter::class, 'is_active', route('cms.quran-chapters.index'));
        }

        if (Gate::allows('view quran-verses')) {
            $cards[] = $this->visibleCard('Verses', 'ti-notes', 'info', QuranVerse::class, 'is_active', route('cms.quran-verses.index'));
            $cards[] = $this->visibleCard('Verse Translations', 'ti-language', 'secondary', QuranVerseTranslation::class, 'is_active', route('cms.quran-verses.index'));
        }

        if (Gate::allows('view quran-chapters')) {
            $cards[] = $this->todoCard(
                'Missing Verses',
                QuranChapter::withCount('verses')->get(['id', 'no_of_verses'])->filter(fn($chapter) => $chapter->verses_count < $chapter->no_of_verses)->count(),
                'chapter',
                route('cms.quran-chapters.index')
            );
        }

        return $cards;
    }

    private function hadith(): array
    {
        $cards = [];

        if (Gate::allows('view hadith-collections')) {
            $cards[] = $this->visibleCard('Collections', 'ti-folders', 'primary', HadithCollection::class, 'is_active', route('cms.hadith-collections.index'));
        }

        if (Gate::allows('view hadith-books')) {
            $cards[] = $this->visibleCard('Books', 'ti-book', 'info', HadithBook::class, 'is_active', route('cms.hadith-books.index'));
        }

        if (Gate::allows('view hadith-chapters')) {
            $cards[] = $this->visibleCard('Chapters', 'ti-layout-list', 'secondary', HadithChapter::class, 'is_active', route('cms.hadith-chapters.index'));
        }

        if (Gate::allows('view hadith-verses')) {
            $card = $this->visibleCard('Hadiths', 'ti-notes', 'success', HadithVerse::class, 'is_active', route('cms.hadith-verses.index'));
            // Where the source says nothing, what is here counts as everything.
            $total = HadithCollection::get(['available_hadith', 'imported_hadith_count'])
                ->sum(fn($collection) => $collection->available_hadith ?: $collection->imported_hadith_count);

            $cards[] = $card['count'] < $total ? ['value' => $card['value'] . ' of ' . number_format($total)] + $card : $card;
        }

        return $cards;
    }

    private function courses(): array
    {
        $cards = [];

        if (Gate::allows('view courses')) {
            $cards[] = $this->visibleCard('Courses', 'ti-school', 'primary', LmsCourse::class, 'status', route('cms.courses.index'));
        }

        if (Gate::allows('view chapters')) {
            $cards[] = $this->visibleCard('Chapters', 'ti-layout-list', 'info', LmsChapter::class, 'status', route('cms.courses.index'));
        }

        if (Gate::allows('view lessons')) {
            $cards[] = $this->visibleCard('Lessons', 'ti-notes', 'secondary', LmsLesson::class, 'status', route('cms.lessons.index'));
            $cards[] = $this->todoCard('Lessons Without Content', LmsLesson::whereDoesntHave('allContents')->count(), 'lesson', route('cms.lessons.index'));
        }

        return $cards;
    }

    private function imports(): array
    {
        if (Gate::denies('view import-logs')) {
            return [];
        }

        $stats  = $this->importLogRepository->getStats();
        $status = $stats['last']?->displayStatus();
        $href   = route('cms.import-logs.index');
        $cards  = [
            ['label' => 'Total Imports', 'icon' => 'ti-history', 'color' => 'primary', 'value' => number_format($stats['total'])],
            ['label' => 'Completed', 'icon' => 'ti-circle-check', 'color' => 'success', 'value' => number_format($stats['completed'])],
            ['label' => 'Need Attention', 'icon' => 'ti-alert-triangle', 'color' => $stats['attention'] ? 'warning' : 'success', 'value' => number_format($stats['attention'])],
            [
                'label' => 'Last Import',
                'icon'  => 'ti-clock',
                'color' => 'info',
                'value' => $stats['last']?->created_at->locale('en')->diffForHumans() ?? 'Never',
                'note'  => in_array($status, [ImportStatus::QUEUED, ImportStatus::RUNNING], true) ? $status->label() : null,
            ],
        ];

        return array_map(fn(array $card) => $card + ['href' => $href], $cards);
    }

    private function people(): array
    {
        $count = fn(string $method, array $roles) => number_format(User::whereHas('roles', fn($q) => $q->$method('name', $roles))->count());
        $cards = [];

        if (Gate::allows('view users')) {
            $cards[] = ['label' => 'Users', 'icon' => 'ti-users', 'color' => 'primary', 'value' => $count('whereIn', ['Customer']), 'href' => route('cms.users.index')];
        }

        if (Gate::allows('view staffs')) {
            $cards[] = ['label' => 'Staff', 'icon' => 'ti-user-check', 'color' => 'info', 'value' => $count('whereNotIn', ['Customer', 'Developer', 'Owner']), 'href' => route('cms.staffs.index')];
        }

        return $cards;
    }

    /** How many there are, and how many of them visitors do not see. $column is "is_active" or "status". */
    private function visibleCard(string $label, string $icon, string $color, string $model, string $column, string $href): array
    {
        $counts = $model::query()->toBase()->selectRaw("count(*) as total, sum(case when {$column} = 1 then 0 else 1 end) as hidden")->first();
        $note   = $counts->hidden ? number_format($counts->hidden) . ' hidden' : 'All visible';

        return compact('label', 'icon', 'color', 'href') + [
            'count' => (int) $counts->total,
            'value' => number_format($counts->total),
            'note'  => $counts->total ? $note : null,
        ];
    }

    /** Something that should be zero. */
    private function todoCard(string $label, int $count, string $unit, string $href): array
    {
        return compact('label', 'href') + [
            'icon'  => $count ? 'ti-alert-triangle' : 'ti-circle-check',
            'color' => $count ? 'warning' : 'success',
            'value' => number_format($count),
            'note'  => $count ? str($unit)->plural($count)->append(' to complete')->value() : null,
        ];
    }
}
