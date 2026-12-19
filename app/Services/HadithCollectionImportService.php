<?php
namespace App\Services;

use App\Enums\HadithCollectionType;
use App\Enums\ImportSource;
use App\Enums\ImportType;
use App\Models\HadithCollection;
use App\Models\HadithCollectionTranslation;
use App\Services\HadithCollection\CollectionSource;
use App\Services\HadithCollection\CollectionTexts;
use App\Services\HadithCollection\HadithApiSource;
use App\Services\HadithCollection\JsonFileSource;
use App\Services\HadithCollection\SunnahSource;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Imports hadith collections from any source. A source only translates its own data into the
 * common format of CollectionSource; everything after that is the same for all of them.
 *
 * Importing again refreshes the text and counts of that source. It never touches priority,
 * the active switch, or languages the source does not have.
 */
class HadithCollectionImportService
{
    public function __construct(
        protected ImportLogService $importLogService
    ) {}

    /**
     * @return array{status:bool, message:string, warnings:string[], log_id:int}
     */
    public function importCollections(HadithCollectionType $type, int $userId): array
    {
        return $this->importLogService->run(
            ImportType::COLLECTIONS,
            ImportSource::ofCollections($type),
            'All collections',
            fn() => $this->import($type, $userId)
        );
    }

    private function import(HadithCollectionType $type, int $userId): array
    {
        try {
            // Download everything first, so a failed call changes nothing.
            $rows = $this->source($type)->collections();

            if (! $rows) {
                throw new RuntimeException('The source returned no collections.');
            }

            return DB::transaction(fn() => $this->save($type, $rows, $userId));
        } catch (Throwable $e) {
            return ['status' => false, 'message' => 'Import failed: ' . $this->importLogService->explain($e), 'warnings' => []];
        }
    }

    public function source(HadithCollectionType $type): CollectionSource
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
                // Shows up by itself when an import brings its first hadiths.
                $collection->auto_hidden = $collection->is_active ? null : true;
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

            foreach (CollectionTexts::for($collection->slug) as $lang => $text) {
                $translation = HadithCollectionTranslation::firstOrNew(
                    ['hadith_collection_id' => $collection->id, 'lang' => $lang],
                    ['created_by' => $userId]
                );
                $translation->fill(array_filter($text, fn($field) => ! $translation->$field, ARRAY_FILTER_USE_KEY))->save();
            }
        }

        return [
            'status'        => true,
            'message'       => "{$type->label()} import completed. New: {$new}, Updated: {$updated}",
            'warnings'      => [],
            'new_count'     => $new,
            'updated_count' => $updated,
        ];
    }
}
