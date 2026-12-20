<?php
namespace App\Repository\Course;

use Illuminate\Database\Eloquent\Model;

/** Titles of a course, chapter or lesson, posted as ['en' => '...', 'ml' => '...']. An empty one is left as it is. */
trait SavesTitles
{
    private function saveTitles(Model $model, array $titles, bool $online): void
    {
        foreach (array_filter($titles) as $lang => $title) {
            $translation = $model->allTranslations()->firstOrNew(['lang' => $lang], ['status' => $online]);
            $translation->fill(['title' => $title])->save();
        }
    }
}
