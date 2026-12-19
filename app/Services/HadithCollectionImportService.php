<?php
namespace App\Services;

use App\Enums\HadithCollectionType;
use App\Models\HadithBook;
use App\Models\HadithCollection;
use App\Models\HadithCollectionTranslation;
use App\Services\HadithCollection\CollectionSource;
use App\Services\HadithCollection\HadithApiSource;
use App\Services\HadithCollection\JsonFileSource;
use App\Services\HadithCollection\SunnahSource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Imports hadith collections from any source. A source only translates its own data into the
 * common format of CollectionSource; everything after that is the same for all of them.
 *
 * Importing again refreshes the text and counts of that source. It never touches priority,
 * the active switch, languages the source does not have, or a book that already has a collection.
 */
class HadithCollectionImportService
{
    /**
     * @return array{status:bool, message:string, warnings:string[]}
     */
    public function importCollections(HadithCollectionType $type, int $userId): array
    {
        try {
            // Download everything first, so a failed call changes nothing.
            $rows = $this->source($type)->collections();

            if (! $rows) {
                throw new RuntimeException('The source returned no collections.');
            }

            return DB::transaction(fn() => $this->save($type, $rows, $userId));
        } catch (RuntimeException $e) {
            // Database errors are RuntimeExceptions too, but their text is not meant for staff.
            $message = $e::class === RuntimeException::class ? $e->getMessage() : 'the collections could not be saved.';
            Log::error("[HadithCollectionImport] {$type->value}: {$e->getMessage()}");
        } catch (Throwable $e) {
            $message = 'the source sent data in an unexpected format.';
            Log::error("[HadithCollectionImport] {$type->value}: {$e->getMessage()}", ['trace' => $e->getTraceAsString()]);
        }

        return ['status' => false, 'message' => "Import failed: {$message}", 'warnings' => []];
    }

    /**
     * Link a freshly imported book to the collection with the same slug, if it has none yet.
     *
     * @return string|null A warning when that collection has not been imported.
     */
    public function linkBook(HadithBook $book, HadithCollectionType $type): ?string
    {
        if ($book->hadith_collection_id) {
            return null;
        }

        $collection = HadithCollection::where('type', $type)->where('slug', $book->slug)->first();

        if (! $collection) {
            return "Book '{$book->slug}' has no collection yet. Run Import Collections and choose '{$type->label()}'.";
        }

        $book->update(['hadith_collection_id' => $collection->id]);

        return null;
    }

    private function source(HadithCollectionType $type): CollectionSource
    {
        return app(match ($type) {
            HadithCollectionType::SUNNAH => SunnahSource::class,
            HadithCollectionType::HADITH => HadithApiSource::class,
            HadithCollectionType::OTHER  => JsonFileSource::class,
        });
    }

    private function save(HadithCollectionType $type, array $rows, int $userId): array
    {
        $new      = 0;
        $updated  = 0;
        $linked   = 0;
        $priority = (int) HadithCollection::max('priority');

        foreach ($rows as $row) {
            $translations = $row['translations'];
            unset($row['translations']);

            // null = this source does not know it, so a value typed in by staff stays.
            $row = array_filter($row, fn($value) => $value !== null);

            $collection = HadithCollection::firstOrNew(['type' => $type, 'slug' => $row['slug']]);

            if ($collection->exists) {
                $updated++;
            } else {
                $new++;
                $collection->priority  = ++$priority;
                $collection->is_active = $row['available_hadith'] > 0;
            }

            $collection->fill($row)->save();

            foreach ($translations as $lang => $translation) {
                if (empty($translation['name'])) {
                    continue;
                }

                HadithCollectionTranslation::updateOrCreate(
                    ['hadith_collection_id' => $collection->id, 'lang' => $lang],
                    array_filter($translation, fn($value) => $value !== null) + ['created_by' => $userId]
                );
            }

            // Books are not imported from sunnah.com, so a book with the same slug is from another source.
            if ($type !== HadithCollectionType::SUNNAH) {
                $linked += HadithBook::where('slug', $collection->slug)
                    ->whereNull('hadith_collection_id')
                    ->update(['hadith_collection_id' => $collection->id]);
            }
        }

        return [
            'status'   => true,
            'message'  => "{$type->label()} import completed. New: {$new}, Updated: {$updated}, Books linked: {$linked}",
            'warnings' => [],
        ];
    }
}
