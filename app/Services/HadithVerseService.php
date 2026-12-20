<?php
namespace App\Services;

use App\Http\Resources\Api\HadithBookResource;
use App\Http\Resources\Api\HadithChapterResource;
use App\Http\Resources\Api\HadithVerseResource;
use App\Repository\Hadith\HadithBookInterface;
use App\Repository\Hadith\HadithChapterInterface;
use App\Repository\Hadith\HadithVerseInterface;

class HadithVerseService
{
    public function __construct(
        protected HadithBookInterface $hadithBookRepository,
        protected HadithChapterInterface $hadithChapterRepository,
        protected HadithVerseInterface $hadithVerseRepository
    ) {}

    public function getVerses(string $bookSlug, string $chapterSlug, array $filters, int $perPage = 10): array
    {
        $book    = $this->hadithBookRepository->getBySlugWithActiveTranslation($bookSlug, $filters['translation'] ?? null);
        $chapter = $this->hadithChapterRepository->getBySlugAndBook($chapterSlug, $book, $filters['translation'] ?? null);

        $paginatedVerses = $this->hadithVerseRepository->getPaginatedVersesWithFilters($book, $chapter, $filters, $perPage);

        return [
            'book'    => new HadithBookResource($book),
            'chapter' => new HadithChapterResource($chapter),
            'verses'  => HadithVerseResource::collection($paginatedVerses)->response()->getData(true),
        ];
    }

    /** Every hadith of a book, also of a book without chapters. */
    public function getBookVerses(string $bookSlug, array $filters, int $perPage): array
    {
        $book   = $this->hadithBookRepository->getBySlugWithActiveTranslation($bookSlug, $filters['translation'] ?? null);
        $verses = $this->hadithVerseRepository->getPaginatedVersesWithFilters($book, null, $filters, $perPage);

        return [
            'book'   => new HadithBookResource($book),
            'verses' => HadithVerseResource::collection($verses)->response()->getData(true),
        ];
    }

    /** A hadith of any book of the collection, in the form of getVerse(). */
    public function getVerseInCollection(string $type, string $collectionSlug, string $hadithNumber, array $filters): array
    {
        $verse = $this->hadithVerseRepository->findInCollection($type, $collectionSlug, $hadithNumber, $filters['book'] ?? null);

        abort_if($verse === null, 404, 'Hadith not found.');

        return $this->getVerse($verse->book->slug, $verse->hadith_number, $filters);
    }

    public function getVerse(string $bookSlug, string $hadithNumber, array $filters): array
    {
        $lang = $filters['translation'] ?? null;

        $book  = $this->hadithBookRepository->getBySlugWithActiveTranslation($bookSlug, $lang);
        $verse = $this->hadithVerseRepository->getByBookAndNumber($hadithNumber, $book, $lang);

        return [
            'book'    => new HadithBookResource($book),
            'chapter' => $verse->chapter ? new HadithChapterResource($verse->chapter) : null,
            'verses'  => ['data' => [new HadithVerseResource($verse)]],
        ];
    }
}
