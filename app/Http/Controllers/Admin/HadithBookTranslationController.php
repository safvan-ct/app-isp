<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\HadithBookTranslation\StoreRequest;
use App\Models\HadithBookTranslation;
use App\Repository\Hadith\HadithBookInterface;
use App\Repository\Hadith\HadithBookTranslationInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Yajra\DataTables\Facades\DataTables;

class HadithBookTranslationController extends Controller implements HasMiddleware
{
    public function __construct(
        protected HadithBookInterface $hadithBookRepository,
        protected HadithBookTranslationInterface $hadithBookTranslationRepository,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('view hadith-book-translations'), only: ['index', 'dataTable']),
            new Middleware(PermissionMiddleware::using('store hadith-book-translation'), only: ['store']),
            new Middleware(PermissionMiddleware::using('update hadith-book-translation'), only: ['update']),
            new Middleware(PermissionMiddleware::using('active hadith-book-translation'), only: ['status']),
        ];
    }

    public function index(string | int $bookId, ?string $translationId = null): View
    {
        $book = $this->hadithBookRepository->find($bookId);
        abort_if(! $book, 404);

        $translation  = $translationId ? $this->hadithBookTranslationRepository->find($translationId) : null;
        $translations = $this->hadithBookTranslationRepository->dataTable($bookId)->get();

        return view('admin.hadith.book-translation', compact('book', 'translation', 'translations'));
    }

    public function dataTable(Request $request): JsonResponse
    {
        $query = $this->hadithBookTranslationRepository->dataTable($request->book_id);

        return DataTables::of($query)->make(true);
    }

    public function store(StoreRequest $request): RedirectResponse
    {
        $redirect = to_route('admin.hadith-book-translations.index', [$request->hadith_book_id]);

        try {
            $this->hadithBookTranslationRepository->store($request->validated() + ['created_by' => Auth::id()]);
            return $redirect->with('success', 'Book translation created successfully');
        } catch (Exception $e) {
            return $redirect->withInput()->with('error', $e->getMessage());
        }
    }

    public function update(StoreRequest $request, HadithBookTranslation $hadithBookTranslation): RedirectResponse
    {
        try {
            $this->hadithBookTranslationRepository->update($request->validated() + ['created_by' => Auth::id()], $hadithBookTranslation);
            return to_route('admin.hadith-book-translations.index', [$request->hadith_book_id])
                ->with('success', 'Book translation updated successfully');
        } catch (Exception $e) {
            return to_route('admin.hadith-book-translations.index', [$request->hadith_book_id, $hadithBookTranslation->id])
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function status(HadithBookTranslation $hadithBookTranslation): JsonResponse
    {
        try {
            $this->hadithBookTranslationRepository->status($hadithBookTranslation);
            return response()->json(['message' => 'Book translation status updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
