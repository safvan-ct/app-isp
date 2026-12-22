<?php
namespace App\Services\Lms;

/** Says what is wrong in the lesson files. A lesson with a problem is not imported. */
class LmsLessonFileChecker
{
    /** Lessons give the Quran and the sunnah, not the views of the schools (README, rule 5) */
    private const SCHOOLS = '/(?<!al-)\b(hanafi|maliki|shafi\'?i|hanbali|madh?hab)s?\b|ഹനഫ|മാലികീ|ശാഫിഈ|ഹൻബല|മദ്ഹബ/iu';

    public function __construct(
        protected LmsLessonSources $sources,
    ) {}

    /** @return string[] Problems of the outline */
    public function courseProblems(array $course): array
    {
        $problems = [];
        $chapters = collect($course['chapters'] ?? []);
        $lessons  = $chapters->flatMap(fn($chapter) => $chapter['lessons']);

        foreach (['title', 'desc', 'type', 'sort'] as $field) {
            if (empty($course[$field])) {
                $problems[] = "course.json has no {$field}.";
            }
        }

        foreach (['chapter' => $chapters, 'lesson' => $lessons] as $what => $items) {
            foreach ($items->pluck('slug')->duplicates()->unique() as $slug) {
                $problems[] = "The {$what} \"{$slug}\" is twice in this course.";
            }
            foreach ($items as $item) {
                if (empty($item['title']['en'])) {
                    $problems[] = "The {$what} \"{$item['slug']}\" has no English title.";
                }
            }
        }

        return $problems;
    }

    /**
     * @param  array  $outline  The lesson in course.json
     * @return string[]
     */
    public function lessonProblems(array $lesson, array $outline): array
    {
        $problems  = [];
        $languages = LmsLessonFiles::languages($lesson);

        foreach ($languages as $lang) {
            $name  = config("app.languages.{$lang}");
            $notes = LmsLessonFiles::text($lesson[$lang]['notes'] ?? null);

            if (empty($outline['title'][$lang])) {
                $problems[] = "No {$name} title in course.json.";
            }
            if (trim(strip_tags($notes)) === '') {
                $problems[] = "No {$name} notes.";
            }
            if (preg_match('/\p{Arabic}[\p{Arabic}\s،؛]{40,}/u', $notes)) {
                $problems[] = "The {$name} notes quote a long Arabic text. Put the verse or hadith into the references.";
            }
            if (preg_match('/<(?!\/?(h3|p|ul|ol|li|strong|em)>)/i', $notes)) {
                $problems[] = "The {$name} notes use HTML that is not allowed.";
            }
            if (count($lesson[$lang]['key_notes'] ?? []) < 2) {
                $problems[] = "Fewer than 2 {$name} key points.";
            }
        }

        return [
            ...$problems,
            ...$this->referenceProblems($lesson['references'] ?? [], $languages),
            ...$this->questionProblems($lesson['questions'] ?? [], $languages),
            ...$this->citationProblems($lesson, $languages),
        ];
    }

    /**
     * The sources named in the notes (LmsCitations) must be in the references, the same in every language,
     * and no text may name a school.
     */
    private function citationProblems(array $lesson, array $languages): array
    {
        $problems = [];
        $verses   = [];
        $hadiths  = [];

        foreach ($lesson['references'] ?? [] as $reference) {
            foreach ($reference['quran'] ?? [] as $source) {
                if ($range = $this->sources->range($source['at'] ?? '')) {
                    $verses[] = [$range[0], $range[1], $range[2] ?? $range[1]];
                }
            }
            foreach ($reference['hadith'] ?? [] as $source) {
                $hadith = $this->sources->hadith($source['at'] ?? '');
                if ($hadith && $hadith->hadith_number !== null) {
                    $hadiths[explode('/', $source['at'])[1]][] = $hadith->hadith_number;
                }
            }
        }

        $cited = [];
        foreach ($languages as $lang) {
            $name  = config("app.languages.{$lang}");
            $text  = LmsLessonFiles::text($lesson[$lang]['notes'] ?? null);
            $found = LmsCitations::find($text);

            foreach ($found as $key => $written) {
                if (! $this->isReferenced($key, $verses, $hadiths)) {
                    $problems[] = "The {$name} notes cite \"{$written}\", which is not in the references.";
                }
            }
            $cited[$lang] = array_keys($found);
            sort($cited[$lang]);

            $all = $text . ' ' . implode(' ', $lesson[$lang]['key_notes'] ?? []) . ' ' . ($lesson[$lang]['desc'] ?? '');
            if (preg_match(self::SCHOOLS, strip_tags($all), $match)) {
                $problems[] = "The {$name} text names a school (\"{$match[0]}\"). Give the Quran and the sunnah instead.";
            }
        }

        if (count(array_unique(array_map('json_encode', $cited))) > 1) {
            $problems[] = 'The languages do not cite the same verses and hadiths.';
        }

        return $problems;
    }

    /** "quran:5:6-7" inside a referenced range, "hadith:bukhari:135" a referenced hadith with that number */
    private function isReferenced(string $key, array $verses, array $hadiths): bool
    {
        $parts = explode(':', $key, 3);

        if ($parts[0] === 'quran') {
            [$chapter, $range] = [(int) $parts[1], explode('-', $parts[2])];
            [$from, $to] = [(int) $range[0], (int) ($range[1] ?? $range[0])];

            return collect($verses)->contains(fn($v) => $v[0] === $chapter && $v[1] <= $from && $to <= $v[2]);
        }

        // A hadith number can be "234 a" or "4513, 4514": the citation may give it whole, one of its parts, or its digits
        return collect($hadiths[$parts[1]] ?? [])->contains(function (string $number) use ($parts) {
            $whole = LmsCitations::number($number);
            $each  = array_map([LmsCitations::class, 'number'], preg_split('/[,;]/', $number));

            return in_array($parts[2], [$whole, ...$each], true) || $parts[2] === preg_replace('/\D.*$/', '', $whole);
        });
    }

    private function referenceProblems(array $references, array $languages): array
    {
        $problems = $references ? [] : ['No references.'];

        foreach ($references as $reference) {
            foreach ($languages as $lang) {
                if (empty($reference['title'][$lang]) || empty($reference['text'][$lang])) {
                    $problems[] = 'A reference has no title or explanation in ' . config("app.languages.{$lang}") . '.';
                }
            }
            if (empty($reference['quran']) && empty($reference['hadith'])) {
                $problems[] = 'The reference "' . ($reference['title']['en'] ?? '') . '" names no verse or hadith.';
            }
            foreach ($reference['quran'] ?? [] as $source) {
                $problems[] = $this->sources->verseProblem($source);
            }
            foreach ($reference['hadith'] ?? [] as $source) {
                $problems[] = $this->sources->hadithProblem($source);
            }
        }

        return array_values(array_filter($problems));
    }

    private function questionProblems(array $questions, array $languages): array
    {
        $problems = count($questions) >= 3 ? [] : ['Fewer than 3 questions.'];

        foreach ($questions as $index => $question) {
            $name   = 'Question ' . ($index + 1);
            $counts = [];

            foreach ($languages as $lang) {
                $options  = $question[$lang]['options'] ?? [];
                $counts[] = count($options);

                if (empty($question[$lang]['question']) || empty($question[$lang]['explanation'])) {
                    $problems[] = "{$name} has no text or explanation in " . config("app.languages.{$lang}") . '.';
                }
                if (count(array_unique($options)) !== count($options) || in_array('', $options, true)) {
                    $problems[] = "{$name} has an empty or repeated answer.";
                }
            }

            if (count(array_unique($counts)) !== 1 || $counts[0] < 2 || $counts[0] > 4) {
                $problems[] = "{$name} needs 2 to 4 answers, the same number in every language.";
            } elseif (! is_int($question['correct'] ?? null) || $question['correct'] < 0 || $question['correct'] >= $counts[0]) {
                $problems[] = "{$name} does not say which answer is right.";
            }
        }

        return $problems;
    }
}
