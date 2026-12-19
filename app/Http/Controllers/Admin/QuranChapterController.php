<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuranChapter\StoreRequest;
use App\Models\QuranChapter;
use App\Repository\Quran\QuranChapterInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Yajra\DataTables\Facades\DataTables;

class QuranChapterController extends Controller implements HasMiddleware
{
    public function __construct(
        protected QuranChapterInterface $quranChapterRepository,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view quran-chapters'), only: ['index', 'dataTable']),
            new Middleware(PermissionMiddleware::using('update quran-chapter'), only: ['update']),
            new Middleware(PermissionMiddleware::using('active quran-chapter'), only: ['status']),
        ];
    }

    public function index(): View
    {
        return view('admin.quran.chapters');
    }

    public function dataTable(): JsonResponse
    {
        return DataTables::of($this->quranChapterRepository->dataTable())->make(true);
    }

    public function update(StoreRequest $request, QuranChapter $quranChapter): JsonResponse
    {
        try {
            $this->quranChapterRepository->update($request->validated(), $quranChapter);
            return response()->json(['message' => 'Chapter updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function status(QuranChapter $quranChapter): JsonResponse
    {
        try {
            $this->quranChapterRepository->status($quranChapter);
            return response()->json(['message' => 'Chapter status updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
