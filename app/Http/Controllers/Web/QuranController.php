<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Repository\Quran\QuranChapterInterface;
use Illuminate\View\View;

class QuranController extends Controller
{
    public function __construct(
        protected QuranChapterInterface $quranChapterRepository,
    ) {}

    public function quran(): View
    {
        $chapters = $this->quranChapterRepository->getWithTranslations();

        return view('app.quran-chapters', compact('chapters'));
    }

    public function quranChapter(string $id): View
    {
        $chapter = $this->quranChapterRepository->getWithVerses($id);
        abort_if(! $chapter, 404);

        return view('app.quran-verses', compact('chapter'));
    }
}
