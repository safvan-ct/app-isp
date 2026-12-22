# Lesson files

The lessons of the LMS are written here as files and brought into the CMS with **Courses → Import lessons**. They arrive hidden, and go online when a reviewer publishes them.

```
{course}/course.json       titles, level and the outline: chapters and lessons in their order
{course}/{chapter}.json    the written lessons of one chapter, by their slug
```

A chapter without a file, or a lesson that is missing in it, is not written yet. The import then only creates its place in the outline.

## Steps

1. Take the lesson from the outline in `course.json` and add its title in every language you write (`config('app.lesson_languages')` lists the possible ones).
   English is required, the others can follow later. A language that is started must be complete: title, notes, key points, references and quiz.
2. Search our own Quran and hadiths. Several searches fit into one call:
   `php artisan lessons:search "pillars of Islam" "2:255-257" "bukhari 8" --in=both --limit=5 --length=400`
3. Read the texts that were found. Every rule of the lesson needs one of them, so a lesson has as many references as it cites, usually 3 to 10.
4. For a point that has no direct verse or hadith, read the page of a scholar itself, not only a search result. Write its link into `check`, for the reviewer.
5. Write the lesson. `fundamentals-of-islam/introduction-to-islam.json` is the example.
6. `php artisan lessons:check fundamentals-of-islam --chapter=introduction-to-islam`

Both commands only read the database. They need the imported Quran and hadiths.

## Rules

1. **References come only from the Quran, sunnah.com and our own files** (`sunnah/...` and `other/...`). No hadithapi.com (`hadith/...`), no websites.
2. **Never write the text of a verse or hadith.** Give its address: the page shows the text from our database. Say in the notes what it teaches, in own words.
3. **Each address has `words`**: a few words of its English text in our database. A wrong number is found this way.
4. **Only Sahih and Hasan.** Take al-Bukhari and Muslim first. A hadith without a grading is refused, except in these two. When two sources grade one hadith differently, take another hadith.
5. **Only what Allah says in the Quran and what the Prophet said, did or approved.** No schools and no school names (Hanafi, Maliki, Shafi'i, Hanbali, madhhab); `lessons:check` refuses them.
   - **Every rule names its source in brackets right after it**: `(Quran 5:6)`, `(al-Bukhari 135)`, several with `;`: `(al-Bukhari 185; Muslim 235 a)`. In Malayalam: `(ഖുർആൻ 5:6)`, `(ബുഖാരി 135)`. Each cited source must be in the references, and every language cites the same ones. The names are in `App\Services\Lms\LmsCitations`: al-Bukhari, Muslim, Abu Dawud, at-Tirmidhi, an-Nasa'i, Ibn Majah, Malik, Ahmad, al-Adab al-Mufrad, Riyad as-Salihin (ബുഖാരി, മുസ്‌ലിം, അബൂദാവൂദ്, തിർമിദി, നസാഈ, ഇബ്‌നുമാജ, മാലിക്, അഹ്‌മദ്, അദബുൽ മുഫ്റദ്, രിയാദുസ്സ്വാലിഹീൻ). The number is the hadith number as `lessons:search` prints it.
   - When sound hadiths show that the Prophet did a thing in more than one way, give every way, each with its source.
   - A point without a direct verse or hadith (for example nisab in paper money, prayer on an aeroplane) begins with "Scholars have said", names no school, and the page that was read goes into `check`.
6. **Malayalam and Hindi have no hadith texts in our database.** Explain the meaning in own words, and do not present it as a translation.
7. **Write doubts into `check`.** The reviewer sees them in the notes of the import log.
8. Simple words, short sentences, respectful towards everybody. No ruling for the personal case of a reader: send them to a scholar.

The check proves that a reference exists, not that a lesson is right. A person with Islamic knowledge reads every lesson before it is published.

## Format of a lesson

| Field | Content |
|---|---|
| `{lang}.desc` | One sentence for lists |
| `{lang}.notes` | HTML, one string or a list of lines. Allowed: `h3`, `p`, `ul`, `ol`, `li`, `strong`, `em` |
| `{lang}.key_notes` | 2 to 6 short sentences |
| `references[]` | `title` and `text` per language, with `quran`, `hadith` or both |
| `references[].quran[]` | `{"at": "2:255", "words": "..."}`, or a range `2:255-257` |
| `references[].hadith[]` | `{"at": "sunnah/bukhari/2/100080", "words": "..."}`: type, collection, book number and source key, as `lessons:search` prints it |
| `questions[]` | `correct` (the first answer is 0), and per language `question`, `options` (2 to 4, same order in each language) and `explanation`. At least 3 questions |
| `check[]` | Optional: what the reviewer should look at |

## Importing again

- A text is replaced only while it is an untouched draft from these files. What staff edited or published stays.
- **Replace published texts** (a box in the import window) also replaces a published or reviewed lesson when its file changed and nobody on staff edited it: texts, references and quiz. Its languages go offline, back to review. Lessons that did not change stay online.
- References and quiz belong to all languages, so one edited or published language protects them.
- A language that a lesson does not have yet is added, hidden, also to a lesson that was edited or published. Its references and questions get it only while their English text is still that of the file.
- Titles, order and switches are set once. After that they belong to staff.
- A lesson with a problem is not imported. Import Logs shows why.
