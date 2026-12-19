<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\QuranVerseTranslation\StoreRequest;
use App\Models\QuranVerseTranslation;
use App\Repository\Quran\QuranVerseTranslationInterface;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;

class QuranVerseTranslationController extends Controller implements HasMiddleware
{
    public function __construct(
        protected QuranVerseTranslationInterface $quranVerseTranslationRepository,
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('update quran-verse-translation'), only: ['update']),
            new Middleware(PermissionMiddleware::using('active quran-verse-translation'), only: ['status']),
        ];
    }

    public function update(StoreRequest $request, QuranVerseTranslation $quranVerseTranslation): JsonResponse
    {
        try {
            $this->quranVerseTranslationRepository->update($request->validated(), $quranVerseTranslation);
            return response()->json(['message' => 'Verse translation updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function status(QuranVerseTranslation $quranVerseTranslation): JsonResponse
    {
        try {
            $this->quranVerseTranslationRepository->status($quranVerseTranslation);
            return response()->json(['message' => 'Verse translation status updated successfully']);
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
