<?php
namespace App\Services;

use App\Models\HadithBook;
use App\Models\HadithCollection;
use App\Models\HadithCollectionTranslation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Imports the hadith collections listed in database/hadith/collections.json
 * and links each book to its collection.
 *
 * A book that already has a collection is never moved, so changes made in the CMS are kept.
 */
class HadithCollectionImportService
{
    private ?array $collections = null;

    /**
     * @return array{status:bool, message:string, warnings:string[]}
     */
    public function importCollections(int $userId): array
    {
        $new      = 0;
        $updated  = 0;
        $linked   = 0;
        $warnings = [];

        try {
            DB::transaction(function () use ($userId, &$new, &$updated, &$linked, &$warnings) {
                foreach ($this->collections() as $index => $data) {
                    if (HadithCollection::where('name', $data['name'])->where('slug', '!=', $data['slug'])->exists()) {
                        $warnings[] = "Collection '{$data['name']}' already exists with another slug. Skipped.";
                        continue;
                    }

                    $collection = HadithCollection::firstOrNew(['slug' => $data['slug']], ['priority' => $index + 1]);
                    $collection->exists ? $updated++ : $new++;
                    $collection->fill(['name' => $data['name']])->save();

                    foreach ($data['translations'] as $lang => $translation) {
                        HadithCollectionTranslation::updateOrCreate(
                            ['hadith_collection_id' => $collection->id, 'lang' => $lang],
                            $translation + ['created_by' => $userId]
                        );
                    }

                    $linked += HadithBook::whereIn('slug', $data['books'])
                        ->whereNull('hadith_collection_id')
                        ->update(['hadith_collection_id' => $collection->id]);
                }
            });
        } catch (Throwable $e) {
            Log::error("[HadithCollectionImport] {$e->getMessage()}", ['trace' => $e->getTraceAsString()]);

            return ['status' => false, 'message' => 'Collection import failed: ' . $e->getMessage(), 'warnings' => []];
        }

        return [
            'status'   => true,
            'message'  => "Import completed successfully! (New: {$new}, Updated: {$updated}, Books linked: {$linked})",
            'warnings' => $warnings,
        ];
    }

    /**
     * Link a freshly imported book to its collection, if it has none yet.
     *
     * @return string|null A warning when that collection has not been imported.
     */
    public function linkBook(HadithBook $book): ?string
    {
        if ($book->hadith_collection_id) {
            return null;
        }

        $data = collect($this->collections())->first(fn($item) => in_array($book->slug, $item['books'], true));

        if (! $data) {
            return null;
        }

        $collection = HadithCollection::where('slug', $data['slug'])->first();

        if (! $collection) {
            return "Book '{$book->slug}' has no collection yet. Run Import Collections to link it to '{$data['name']}'.";
        }

        $book->update(['hadith_collection_id' => $collection->id]);

        return null;
    }

    private function collections(): array
    {
        return $this->collections ??= json_decode(
            file_get_contents(database_path('hadith/collections.json')), true, flags: JSON_THROW_ON_ERROR
        );
    }
}
