<?php
namespace App\Repository\Lms;

use App\Enums\LmsLessonState;
use App\Models\HadithVerse;
use App\Models\LmsLesson;
use App\Models\LmsLessonContent;
use App\Models\LmsLessonQuestion;
use App\Models\LmsLessonReference;
use App\Models\LmsLessonReferenceHadith;
use App\Models\LmsLessonReferenceQuran;
use App\Models\QuranVerse;
use App\Support\CleanHtml;
use App\Services\Lms\LmsLessonSources;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LmsLessonDetailRepository implements LmsLessonDetailInterface
{
    public function getForEditor(LmsLesson $lesson): LmsLesson
    {
        return $lesson->load([
            'chapter.allTranslations',
            'chapter.course.allTranslations',
            'allTranslations',
            'allContents.reviewer',
            'allReferences.quranReferences.surah.translations',
            'allReferences.hadithReferences.hadithVerse' => fn($q) => $q->with(['translations', 'book.collection']),
            'questions.translations',
        ]);
    }

    // ==========================================
    // Languages
    // ==========================================
    public function saveLanguage(LmsLesson $lesson, string $lang, array $data): void
    {
        DB::transaction(function () use ($lesson, $lang, $data) {
            $lesson->allTranslations()
                ->firstOrNew(['lang' => $lang], ['status' => false])
                ->fill(['title' => $data['title'], 'desc' => $data['desc'] ?? null])
                ->save();

            $texts = [
                'notes'     => CleanHtml::clean($data['notes'] ?? null),
                'key_notes' => $this->keyNotes($data['key_notes'] ?? []),
                'video_url' => $data['video_url'] ?? null,
                'audio_url' => $data['audio_url'] ?? null,
            ];
            $content = $lesson->allContents()->firstOrNew(['lang' => $lang], ['status' => false]);

            if ($content->exists || array_filter($texts)) {
                $content->fill($texts + ['origin' => LmsLessonContent::ORIGIN_STAFF])->save();
            }
        });
    }

    private function keyNotes(array $notes): array
    {
        return collect($notes)
            ->map(fn($note) => ['title' => trim($note['title'] ?? ''), 'desc' => trim($note['desc'] ?? '')])
            ->filter(fn($note) => $note['title'] !== '' || $note['desc'] !== '')
            ->values()
            ->all();
    }

    public function missingForPublish(LmsLesson $lesson, string $lang): array
    {
        $title = $lesson->allTranslations()->where('lang', $lang)->value('title');
        $notes = $lesson->allContents()->where('lang', $lang)->value('notes');

        return array_keys(array_filter([
            'the title' => ! $title,
            'the notes' => trim(strip_tags((string) $notes)) === '',
        ]));
    }

    public function publish(LmsLesson $lesson, string $lang, int $userId): void
    {
        DB::transaction(function () use ($lesson, $lang, $userId) {
            $lesson->allTranslations()->where('lang', $lang)->update(['status' => true]);
            $lesson->allContents()->where('lang', $lang)->update(['status' => true, 'reviewed_by' => $userId, 'reviewed_at' => now()]);
        });
    }

    public function publishMany(array $lessonIds, array $languages, int $userId): array
    {
        $count = ['published' => 0, 'left_out' => 0];

        DB::transaction(function () use ($lessonIds, $languages, $userId, &$count) {
            $lessons = LmsLesson::with(['allTranslations', 'allContents'])->whereIn('id', $lessonIds)->get();

            foreach ($lessons as $lesson) {
                foreach ($languages as $lang) {
                    if ($lesson->state($lang) !== LmsLessonState::REVIEW) {
                        continue;
                    }

                    // The same rule as missingForPublish(), on the loaded texts
                    $title = $lesson->allTranslations->firstWhere('lang', $lang)?->title;
                    $notes = $lesson->allContents->firstWhere('lang', $lang)?->notes;
                    if (! $title || trim(strip_tags((string) $notes)) === '') {
                        $count['left_out']++;
                        continue;
                    }

                    $this->publish($lesson, $lang, $userId);
                    $count['published']++;
                }
            }
        });

        return $count;
    }

    public function unpublish(LmsLesson $lesson, string $lang): void
    {
        DB::transaction(function () use ($lesson, $lang) {
            $lesson->allTranslations()->where('lang', $lang)->update(['status' => false]);
            $lesson->allContents()->where('lang', $lang)->update(['status' => false]);
        });
    }

    /** References and quiz belong to all languages: after a change by staff, an import leaves the whole lesson alone. */
    private function changedByStaff(int $lessonId): void
    {
        LmsLessonContent::where('lesson_id', $lessonId)->update(['origin' => LmsLessonContent::ORIGIN_STAFF]);
    }

    // ==========================================
    // References
    // ==========================================
    public function storeReference(LmsLesson $lesson, array $data): LmsLessonReference
    {
        $this->changedByStaff($lesson->id);

        return $lesson->allReferences()->create($this->referenceTexts($data) + [
            'sort'   => (LmsLessonReference::where('lesson_id', $lesson->id)->max('sort') ?? 0) + 1,
            'status' => true,
        ]);
    }

    public function updateReference(array $data, LmsLessonReference $reference): bool
    {
        $this->changedByStaff($reference->lesson_id);

        return $reference->update($this->referenceTexts($data, $reference));
    }

    /** "title" is the English one, or the first one there is. Languages that are not in the form stay. */
    private function referenceTexts(array $data, ?LmsLessonReference $reference = null): array
    {
        $texts = collect($data['translations'])
            ->map(fn($text, $lang) => ['lang' => $lang, 'title' => trim($text['title'] ?? ''), 'text' => trim($text['text'] ?? '')])
            ->filter(fn($text) => $text['title'] !== '' || $text['text'] !== '');
        $others = collect($reference?->translations)->whereNotIn('lang', config('app.lesson_languages'));

        return [
            'title'        => ($texts['en']['title'] ?? '') ?: $texts->pluck('title')->filter()->first(),
            'translations' => $texts->values()->concat($others)->values()->all(),
            'source_url'   => $data['source_url'] ?? null,
        ];
    }

    public function destroyReference(LmsLessonReference $reference): bool
    {
        $this->changedByStaff($reference->lesson_id);

        return $reference->delete();
    }

    public function storeQuranReference(LmsLessonReference $reference, array $data): LmsLessonReferenceQuran
    {
        $this->changedByStaff($reference->lesson_id);

        return $reference->allQuranReferences()->create([
            'surah_id' => $data['surah_id'],
            'verse_no' => $data['verse_no'],
            'verse_to' => ($data['verse_to'] ?? 0) > $data['verse_no'] ? $data['verse_to'] : null,
            'status'   => true,
        ]);
    }

    public function destroyQuranReference(LmsLessonReferenceQuran $quran): bool
    {
        $this->changedByStaff($quran->reference->lesson_id);

        return $quran->delete();
    }

    public function storeHadithReference(LmsLessonReference $reference, int $hadithId): LmsLessonReferenceHadith
    {
        $this->changedByStaff($reference->lesson_id);

        return $reference->allHadithReferences()->firstOrCreate(
            ['hadith_verse_id' => $hadithId],
            ['verse_no' => (int) HadithVerse::whereKey($hadithId)->value('hadith_number'), 'status' => true]
        );
    }

    public function destroyHadithReference(LmsLessonReferenceHadith $hadith): bool
    {
        $this->changedByStaff($hadith->reference->lesson_id);

        return $hadith->delete();
    }

    public function versesOf(Collection $references): Collection
    {
        if ($references->isEmpty()) {
            return collect();
        }

        $verses = QuranVerse::with('translations')
            ->active()
            ->where(function (Builder $q) use ($references) {
                foreach ($references as $reference) {
                    $q->orWhere(fn($q) => $q->where('quran_chapter_id', $reference->surah_id)
                            ->whereBetween('number_in_chapter', [$reference->verse_no, $reference->verse_to ?? $reference->verse_no]));
                }
            })
            ->orderBy('id')
            ->get();

        return $references->mapWithKeys(fn($reference) => [
            $reference->id => $verses
                ->where('quran_chapter_id', $reference->surah_id)
                ->whereBetween('number_in_chapter', [$reference->verse_no, $reference->verse_to ?? $reference->verse_no])
                ->values(),
        ]);
    }

    // ==========================================
    // Quiz
    // ==========================================
    public function storeQuestion(LmsLesson $lesson, array $data): LmsLessonQuestion
    {
        return DB::transaction(function () use ($lesson, $data) {
            $this->changedByStaff($lesson->id);

            $question = LmsLessonQuestion::create([
                'lesson_id'      => $lesson->id,
                'correct_option' => $data['correct_option'],
                'sort'           => (LmsLessonQuestion::where('lesson_id', $lesson->id)->max('sort') ?? 0) + 1,
                'status'         => true,
            ]);
            $this->saveQuestionTexts($question, $data['translations']);

            return $question;
        });
    }

    public function updateQuestion(array $data, LmsLessonQuestion $question): void
    {
        DB::transaction(function () use ($data, $question) {
            $this->changedByStaff($question->lesson_id);
            $question->update(['correct_option' => $data['correct_option']]);
            $this->saveQuestionTexts($question, $data['translations']);
        });
    }

    /** A language that was emptied in the form is removed. */
    private function saveQuestionTexts(LmsLessonQuestion $question, array $translations): void
    {
        foreach ($translations as $lang => $text) {
            $question->translations()->updateOrCreate(['lang' => $lang], [
                'question'    => $text['question'],
                'options'     => array_values($text['options']),
                'explanation' => $text['explanation'] ?? null,
            ]);
        }

        $question->translations()->whereNotIn('lang', array_keys($translations))->delete();
    }

    public function destroyQuestion(LmsLessonQuestion $question): bool
    {
        $this->changedByStaff($question->lesson_id);

        return $question->delete();
    }

    // ==========================================
    // Search
    // ==========================================
    public function searchQuran(string $text, int $limit = 20): Collection
    {
        $query = QuranVerse::with(['translations', 'chapter.translations'])->active()->orderBy('id')->limit($limit);

        if (preg_match('/^(.+?)[\s:]+(\d{1,3})(?:\s*-\s*(\d{1,3}))?$/u', trim($text), $match)) {
            $found = (clone $query)
                ->whereBetween('number_in_chapter', [(int) $match[2], (int) ($match[3] ?? $match[2])])
                ->whereHas('chapter', fn($q) => ctype_digit($match[1])
                        ? $q->whereKey((int) $match[1])
                        : $q->where('slug', 'like', $this->like(str_replace(' ', '-', $match[1]))))
                ->get();

            if ($found->isNotEmpty()) {
                return $found;
            }
        }

        return $query->whereHas('translations', fn($q) => $this->hasWords($q, $text))->get();
    }

    public function searchHadith(string $text, int $limit = 20): Collection
    {
        $query = HadithVerse::query()
            ->select('hadith_verses.*')
            ->join('hadith_books', 'hadith_verses.hadith_book_id', '=', 'hadith_books.id')
            ->join('hadith_collections', 'hadith_books.hadith_collection_id', '=', 'hadith_collections.id')
            ->with(['translations', 'book.collection'])
            ->where('hadith_verses.is_active', true)
            ->whereIn('hadith_collections.type', LmsLessonSources::HADITH_TYPES)
            ->orderByRaw("case hadith_collections.slug when 'bukhari' then 1 when 'muslim' then 2 else 3 end")
            ->orderByRaw("case hadith_collections.type when 'sunnah' then 1 else 2 end")
            ->orderBy('hadith_collections.priority')
            ->orderBy('hadith_verses.id')
            ->limit($limit);

        if (preg_match('/^(.+?)[\s:#]+(\d+ ?[a-z]?)$/iu', trim($text), $match)) {
            $found = (clone $query)
                ->where('hadith_verses.hadith_number', $match[2])
                ->where(fn($q) => $q->where('hadith_collections.name', 'like', $this->like($match[1]))
                        ->orWhere('hadith_collections.slug', 'like', $this->like(str_replace(' ', '', $match[1]))))
                ->get();

            if ($found->isNotEmpty()) {
                return $found;
            }
        }

        return $query->whereHas('translations', fn($q) => $this->hasWords($q, $text))->get();
    }

    /** Every word must be in the text, in any order. */
    private function hasWords(Builder $query, string $text): Builder
    {
        foreach (preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $query->where('text', 'like', $this->like($word));
        }

        return $query;
    }

    private function like(string $text): string
    {
        return '%' . addcslashes(trim($text), '%_\\') . '%';
    }
}
