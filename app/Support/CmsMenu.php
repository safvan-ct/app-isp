<?php
namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * The menu of the CMS, once: the sidebar, and on phones the tabs, the page buttons and the "More" sheet, are all made from it.
 * It only decides what is shown. The controllers protect the pages.
 */
class CmsMenu
{
    /** Route names that belong to a page */
    private const ROUTES = [
        'quran-chapters'     => ['quran-chapters', 'quran-chapter-translations'],
        'quran-verses'       => ['quran-verses', 'quran-verse-translations'],
        'hadith-collections' => ['hadith-collections', 'hadith-collection-translations'],
        'hadith-books'       => ['hadith-books', 'hadith-book-translations'],
        'hadith-chapters'    => ['hadith-chapters', 'hadith-chapter-translations'],
        'hadith-verses'      => ['hadith-verses', 'hadith-verse-translations'],
        'courses'            => ['courses', 'course-translations'],
        'chapters'           => ['chapters', 'chapter-translations'],
        'lessons'            => ['lessons', 'lesson-translations'],
    ];

    private string $route;

    public function __construct(private User $user, ?string $route = null)
    {
        $this->route = $route ?? (string) Route::currentRouteName();
    }

    /**
     * Only what the person may open. "tab" is the name in the tab bar of a phone; an item without it goes under "More".
     *
     * @return list<array{label: string, icon: string, tab: ?string, url: string, active: bool, children: list<array{label: string, icon: string, url: string, active: bool}>}>
     */
    public function items(): array
    {
        $isDeveloper = $this->user->hasRole('Developer');
        $seesQuran   = $this->user->hasAnyRole(['Developer', 'Owner', 'Admin', 'Quran Admin', 'Quran Staff']);
        $seesHadith  = $this->user->hasAnyRole(['Developer', 'Owner', 'Admin', 'Hadith Admin', 'Hadith Staff']);

        // Needs the permission itself: an Owner without it may open these pages, but they are not in the menu
        $seesStaff = $isDeveloper || $this->user->hasAnyPermission('view staffs', 'view roles');

        return array_values(array_filter([
            $this->item('Dashboard', 'ti-dashboard', 'dashboard', tab: 'Home'),
            $this->group('Quran', 'ti-book', [
                $seesQuran ? $this->page('Chapters', 'ti-book', 'quran-chapters') : null,
                $seesQuran ? $this->page('Verses', 'ti-notes', 'quran-verses') : null,
            ], tab: 'Quran'),
            $this->group('Hadith', 'ti-notes', [
                $seesHadith ? $this->page('Collections', 'ti-folders', 'hadith-collections') : null,
                $seesHadith ? $this->page('Books', 'ti-book', 'hadith-books') : null,
                $seesHadith ? $this->page('Chapters', 'ti-layout-list', 'hadith-chapters') : null,
                $seesHadith ? $this->page('Verses', 'ti-notes', 'hadith-verses') : null,
            ], tab: 'Hadith'),
            $this->user->can('view import-logs') ? $this->item('Import Logs', 'ti-history', 'import-logs') : null,
            $this->group('LMS', 'ti-school', $this->user->can('view courses') ? [
                $this->page('Courses', 'ti-school', 'courses'),
                $this->page('Chapters', 'ti-layout-list', 'chapters'),
                $this->page('Lessons', 'ti-notes', 'lessons'),
            ] : [], tab: 'Courses'),
            $this->user->can('view users') ? $this->item('Users', 'ti-users', 'users') : null,
            $this->group('Staffs and Roles', 'ti-user-check', $seesStaff ? [
                $this->user->can('view staffs') ? $this->page('Staffs', 'ti-user-check', 'staffs') : null,
                $this->user->can('view roles') ? $this->page('Roles', 'ti-shield', 'roles') : null,
                $isDeveloper ? $this->page('Permissions', 'ti-lock', 'permissions') : null,
            ] : []),
            $this->user->can('view api-security') ? $this->item('API Security', 'ti-shield-lock', 'api-security') : null,
            $this->user->can('view settings') ? $this->item('General Settings', 'ti-settings', 'settings') : null,
        ]));
    }

    /** The items of the tab bar */
    public static function tabs(array $items): array
    {
        return array_values(array_filter($items, fn(array $item) => $item['tab']));
    }

    /** The pages under "More": a group gives its pages */
    public static function more(array $items): array
    {
        return collect($items)
            ->reject(fn(array $item) => $item['tab'])
            ->flatMap(fn(array $item) => $item['children'] ?: [$item])
            ->values()
            ->all();
    }

    /** The pages beside the open one */
    public static function siblings(array $items): array
    {
        return collect($items)->firstWhere('active', true)['children'] ?? [];
    }

    private function item(string $label, string $icon, string $name, ?string $tab = null): array
    {
        return [...$this->page($label, $icon, $name), 'tab' => $tab, 'children' => []];
    }

    private function group(string $label, string $icon, array $pages, ?string $tab = null): ?array
    {
        $pages = array_values(array_filter($pages));

        return $pages ? [
            'label'    => $label,
            'icon'     => $icon,
            'tab'      => $tab,
            'url'      => $pages[0]['url'],
            'active'   => in_array(true, array_column($pages, 'active'), true),
            'children' => $pages,
        ] : null;
    }

    private function page(string $label, string $icon, string $name): array
    {
        $patterns = array_map(fn(string $route) => "cms.{$route}.*", self::ROUTES[$name] ?? [$name]);

        return [
            'label'  => $label,
            'icon'   => $icon,
            'url'    => route($name === 'dashboard' ? 'cms.dashboard' : "cms.{$name}.index"),
            'active' => Str::is(["cms.{$name}", ...$patterns], $this->route),
        ];
    }
}
