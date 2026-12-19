<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HadithBook;
use App\Models\HadithChapter;
use App\Models\HadithVerse;
use App\Models\QuranChapter;
use App\Models\QuranVerse;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $counts = [
            'users'           => User::whereHas('roles', fn($q) => $q->whereIn('name', ['Customer']))->count(),
            'staff'           => User::whereHas('roles', fn($q) => $q->whereNotIn('name', ['Customer', 'Developer', 'Owner']))->count(),
            'quran_chapters'  => QuranChapter::count(),
            'quran_verses'    => QuranVerse::count(),
            'hadith_books'    => HadithBook::count(),
            'hadith_chapters' => HadithChapter::count(),
            'hadith_verses'   => HadithVerse::count(),
        ];

        return view('admin.dashboard', compact('counts'));
    }
}
