# Islamic Study Portal: guide for AI agents

Read this before changing code. It describes the one pattern every module follows, what each layer may do, the API contract, the database and the traps.

**If code and this file disagree, the code is right: fix this file in the same change.** See [section 14](#14-keep-this-file-true).

## 1. What this is

A Laravel 12 app (PHP 8.2+, MySQL) with two faces. The public website is a separate project, `isp-web`, and reads the API:

| Face | URL | Output | Used by |
|---|---|---|---|
| Public API | `/api/v1/*` | JSON, read-only, no login | Frontend and mobile clients |
| CMS (staff panel) | `/cms/*` | Blade pages + AJAX JSON | Staff |

It serves three content areas, each translated into `ar`, `en`, `hi`, `ml` (`config('app.languages')`):

- **Quran**: chapters → verses
- **Hadith**: collections → books → chapters → verses (one verse row = one hadith). A collection is a work from one source, such as Sahih al-Bukhari from sunnah.com. A book is a part of it, such as "Revelation"
- **Courses** (menu label "LMS"): courses → chapters → lessons → texts, references and quiz. Each language of a lesson goes online by itself (section 9)

Main packages: spatie/laravel-permission 6, yajra/laravel-datatables 12, Laravel Breeze (login), Pest 3 (tests).

## 2. Commands and working rules

```bash
composer install
php vendor/bin/pest tests/Feature/Cms/HadithBookImportTest.php   # SQLite in memory, never touches MySQL
php artisan route:list --path=api
php artisan queue:work --timeout=0 --memory=512                   # runs the imports of Quran verses, hadith chapters and hadiths; restart it after a code change. Shared hosting: section 12
```

**Working rules, set by the project owner:**

- **Never reset or change the database in `.env`.** No `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe`, migration or seeder. An approval for an earlier task does not count for the next one. If a change needs one of these, finish the code, then tell the user which command is needed and what data it erases. The user decides. If they ask you to run it, back up first.
- **No browser checks.** No headless browser, screenshots or click-throughs. Say in your report that the screens were not opened.
- **Ask before running any test.** Tests are slow here. Name the test files and the expected time, and wait for a yes; a yes counts for that run only, also for a rerun after a fix. Without a yes, finish the work and say in your report that the tests were not run.
- **Only the tests a change needs.** After the yes, run the test files that cover the changed code, once. No full suite and no extra checks. A change to text or docs needs no test.
- Call Pest directly, as above: `php artisan test` can hang when a failing test prints a large error page.

## 3. Folder map

```
app/Http/Controllers/Cms/        staff panel, one controller per entity
app/Http/Controllers/Api/        public API
app/Http/Requests/{Entity}/StoreRequest.php              validation for create AND update
app/Http/Requests/{Entity}/ImportRequest.php             validation of an import (Quran verses; hadith collections, books, chapters and hadiths)
app/Http/Requests/Api/Get*Request.php                    validation of API query parameters
app/Http/Resources/Api/          JSON shape of every API response
app/Repository/{Area}/           XInterface + XRepository: the only place for queries
app/Jobs/                        background work: the imports of Quran verses, hadith chapters and hadiths
app/Services/                    API composition, imports, image upload, outgoing HTTP
app/Services/Lms/                lesson files: reading, checking, finding verses and hadiths, import
app/Console/Commands/            lessons:search and lessons:check, both only read
app/Services/HadithCollection/   one class per hadith source (sunnah.com, hadithapi.com, JSON files)
app/Providers/RepositoryServiceProvider.php              binds each interface to its repository
app/Providers/AuthServiceProvider.php                    Developer/Owner bypass
bootstrap/app.php                middleware aliases and JSON error format
routes/{api,cms,web,auth}.php    web.php includes cms.php and auth.php
resources/views/cms/             CMS views
public/cms/js/custom.js          shared CMS AJAX helpers
database/{courses,hadees}/       JSON source data
tests/Feature/{Cms,Api,Auth}/    feature tests
tests/Pest.php                   test helpers: actingAsDeveloper(), createHadithBook([...])
```

## 4. The pattern

There is exactly one way to build each kind of feature. Do not add a second one.

```
CMS:    route → Cms\XController → XInterface → XRepository → Model
                     ↑ XStoreRequest (validation + uniqueness)

API:    route → Api\XController → XService → XInterface → XRepository → Model
                     ↑ GetX(s)Request          ↓ XResource (JSON shape)
```

**Copy from these files** when you add something:

| Need | Reference |
|---|---|
| CMS controller | `app/Http/Controllers/Cms/LmsCourseController.php` |
| Interface + repository | `app/Repository/Lms/LmsCourseInterface.php`, `app/Repository/Lms/LmsCourseRepository.php` |
| Request with a scoped unique rule | `app/Http/Requests/LmsCourseTranslation/StoreRequest.php` |
| API controller + service | `app/Http/Controllers/Api/LmsCourseController.php`, `app/Services/LmsCourseService.php` |
| API request | `app/Http/Requests/Api/GetLmsCoursesRequest.php` |
| API resource | `app/Http/Resources/Api/LmsCourseListResource.php` |
| CMS view | `resources/views/cms/lms/index.blade.php` |
| CMS test | `tests/Feature/Cms/QuranCmsTest.php` |
| API test | `tests/Feature/Api/LmsCourseApiTest.php` |

## 5. Rules per layer

Two exceptions exist: `DashboardController` counts rows directly, and `Controllers/Auth` is Laravel Breeze code with inline validation. Do not copy either.

### Routes
- CMS routes sit in the `cms.` group of `routes/cms.php`, behind `auth` and `not.customer`.
- URLs are plural kebab-case: `hadith-chapter-translations`.
- Per entity: `X/dataTable` (older screens), `X/status/{model}` (PATCH), `X/sort` (POST, courses area), then `Route::resource(...)->only(...)`.
- Put fixed paths such as `hadith-books/dataTable` **above** routes with a parameter, or the parameter swallows them.
- The route parameter name must match the controller argument (`{hadith_book}` ↔ `HadithBook $hadithBook`). A missing record then returns 404 by itself.

### Controllers
- `implements HasMiddleware`; permissions are declared in `middleware()` with `PermissionMiddleware::using(...)`. Every public action needs one.
- Inject interfaces, never repository classes. Property names are camelCase: `$courseRepository`.
- **LMS code is called `Lms…`** and its tables `lms_…`, like `Hadith…` and `hadith_…`. The addresses, route names, permissions and columns have no prefix: `/cms/courses`, `view courses`, `course_id`.
- Every method has a return type: `View`, `JsonResponse` or `RedirectResponse`.
- No Eloquent queries and no `$request->validate()`. Pass `$request->validated()` on, never `$request->all()` (only `sort` reads the raw body).
- Writes use this exact form:

```php
public function update(StoreRequest $request, Course $course): JsonResponse
{
    try {
        $this->courseRepository->update($request->validated(), $course);
        return response()->json(['message' => 'Course updated successfully']);
    } catch (Exception $e) {
        return response()->json(['message' => $e->getMessage()], 500);
    }
}
```

Exception: the Quran and Hadith **chapter/book/verse translation** screens post normal forms, so their `store` and `update` redirect with a `success` or `error` flash message.

### Requests
- One `StoreRequest` per entity for create and update. Tell them apart by the bound model: `$this->route('course')?->id`.
- Rules are arrays, not `'a|b'` strings.
- Clean input (lowercase keys and so on) in `prepareForValidation()`, so the unique check sees the final value.

### Repositories
Standard method names. Use them, do not invent synonyms:

| Method | Signature | Notes |
|---|---|---|
| `dataTable` | `(...filters): Builder` | Unexecuted query for DataTables |
| `find` | `(int\|string $id): ?Model` | |
| `store` | `(array $data): Model` | Sets defaults such as `sort` |
| `update` | `(array $data, Model $m): bool` | |
| `status` | `(Model\|string $m): bool` | Toggles `status` or `is_active` |
| `sort` | `(array $data): void` | `[{id, sort}, ...]` |
| `destroy` | `(Model $m): bool` | |
| `getPaginated…WithFilters` | `(…, array $filters, int $perPage)` | API lists |
| `getBySlug…` | `(string $slug, …): Model` | API single record, throws 404 |

- Type the method in the interface **and** the class. Bind new pairs in `RepositoryServiceProvider`.
- The languages, references and quiz of a lesson share one `LmsLessonDetailInterface` with suffixed names (`saveLanguage`, `storeQuranReference`). Courses, chapters and lessons save their titles through the trait `SavesTitles`.

### Services
Only for API composition, imports, files and outgoing HTTP. CMS CRUD goes from controller straight to repository. Read settings with `config()`, never `env()`, outside `config/`.

### Models
- `hasMany()` and `hasOne()` of an LMS model need the key as second argument (`'course_id'`): Laravel would guess `lms_course_id`.
- `$fillable`, `$casts` (booleans always cast), typed relations, `scopeActive()`.
- **`translations()` returns active rows only.** On some Quran and Hadith models it also has a fixed `select()`: a new translation column stays null until you add it there. Course models and `QuranVerse` also offer `allTranslations()`.

## 6. Uniqueness

Every unique key in the database needs a matching validation rule, so a duplicate returns **422 with a field error, not a 500 SQL error**. `tests/Feature/Cms/UniquenessTest.php` checks this.

| Table | Unique key | Checked by |
|---|---|---|
| `lms_courses` | `slug` | `LmsCourse/StoreRequest` |
| `lms_chapters` | `course_id + slug` | `LmsChapter/StoreRequest` |
| `lms_lessons` | `chapter_id + slug` | `LmsLesson/StoreRequest`, stricter: unique in the whole course, because the website opens a lesson by course and slug |
| `lms_lesson_contents`, `lms_lesson_question_translations` | `parent_id + lang` | no rule: saving updates the row of that language |
| `lms_chapter_translations`, `lms_lesson_translations` | `parent_id + lang` | no rule: saving updates the row of that language |
| Other `*_translations` | `parent_id + lang` | `{Entity}Translation/StoreRequest` ¹ |
| `quran_chapters` | `name`; `slug` | `QuranChapter/StoreRequest`; slug is not editable |
| `quran_verses` | `quran_chapter_id + number_in_chapter` | not editable |
| `hadith_collections` | `type + slug` | `HadithCollection/StoreRequest`; both are fixed after creation, and staff can only add type `other` |
| `hadith_books` | `slug`; `hadith_collection_id + number` | not editable, set by the import |
| `hadith_chapters` | `hadith_book_id + slug`; `hadith_book_id + source_key` | `HadithChapter/StoreRequest`; `source_key` is not editable, set by the import |
| `hadith_verses` | `hadith_book_id + source_key` | not editable, set by the import. `hadith_number` is not unique: sources repeat numbers |
| `users` | `email` (soft-deleted users still count) | `User`, `Staff`, `ProfileUpdateRequest`, registration |
| `roles`, `permissions` | `name + guard_name` | `Role`, `Permission` |
| `settings` | `key` (stored lowercase) | `Settings/StoreRequest` |

¹ A Quran verse has no `ar` translation: Arabic is `quran_verses.text`. The verse and the language of an existing translation are fixed.

Form of a scoped rule:

```php
Rule::unique('lms_course_translations', 'lang')
    ->where(fn($q) => $q->where('course_id', $courseId))
    ->ignore($this->route('course_translation')?->id),
```

Never pass request input to `ignore()`: that lets a client skip the check and is unsafe in SQL. Use the route model only.

## 7. `status` or `is_active`?

| Tables | "Visible" column |
|---|---|
| `quran_*`, `hadith_*`, `users` | `is_active` |
| `lms_courses`, `lms_chapters`, `lms_lessons`, `lms_lesson_*`, `lms_course_translations`, `lms_chapter_translations`, `lms_instructors` | `status` |

**`hadith_verses.status` is text: the hadith grading, such as "Sahih".** Never toggle it or treat it as a boolean. Do not merge the two names.

## 8. API reference

Base `/api/v1`. GET only, no login.

**Protection.** Everything is set in `.env`; the code is in `routes/api.php`, `config/cors.php`, `config/api.php` and two middleware.

- `OnlyFromWebsite`: only a website in `WEBSITE_URLS` (`Origin`, else `Referer`) may call, others get 403. Empty: everybody may. A script can imitate a website, so this is a first filter, not a lock. Never treat API data as private.
- Limits per IP: `API_PER_MINUTE` (60), `API_PER_DAY` (1500) and `API_TEXTS_PER_DAY` (10000 hadiths and verses, `LimitApiTexts`). 0 switches one off. Over a limit: 429 with `Retry-After`. Put `LimitApiTexts` on every new route that returns hadiths or verses.
- `WatchApi` comes first on the route group. It refuses the addresses in `api_blocked_ips` and counts every refused call in `api_refusals` (one row per IP, day and reason), shown in `/cms/api-security`. Code that refuses a call for a new reason adds a case to `ApiRefusalReason` and calls `WatchApi::note()` first. Normal calls are never saved. Rows are deleted after 30 days (`ApiRefusal::KEEP_DAYS`), without a cron job. When these tables fail, the API still answers.
- Browsers keep an answer for 5 minutes, so a change in the CMS can show that much later.
- Do not block `/api` in `robots.txt`: Google must read it to see the pages of `isp-web`.
- Behind a proxy or CDN, set the trusted proxies first. Otherwise all visitors share one IP and one limit.

| Endpoint | Query parameters | Default `per_page` |
|---|---|---|
| `/quran/chapters` | `chapter_name`, `revelation`, `all`, `minimal` + common | 15 |
| `/quran/chapters/{slug}/verses` | common | 15 |
| `/quran/chapters/{slug}/verses/{number}` | `translation` | – |
| `/hadith/collections` | `type` (`sunnah`, `hadith`, `other`), `translation`, `per_page`, `cursor` | 15 |
| `/hadith/collections/{type}/{slug}/hadiths/{number}` | `translation`, `book` (slug) | – |
| `/hadith/books` | `book_name`, `collection` (slug), `type` + common | 10 |
| `/hadith/books/{slug}/chapters` | `chapter_name`, `all`, `minimal` + common | 15 |
| `/hadith/books/{slug}/chapters/{slug}/hadiths` | common | 3 |
| `/hadith/books/{slug}/hadiths` | common | 15 |
| `/hadith/books/{slug}/hadiths/{number}` | `translation` | – |
| `/courses` | **`translation` required**, `type`, `search`, `all` + common | 15 |
| `/courses/{slug}` | **`translation` required** | – |
| `/lessons/{slug}` | **`translation` required** | – |

Common: `translation` (language code), `active` (accepted but ignored: hidden records are never returned), `per_page` (1–100), `cursor`.

- Lists use **cursor pagination**: follow `links.next` or `meta.next_cursor`. `page` is accepted but ignored, and there is no total.
- `all=1` returns everything, without `links` and `meta`.
- `revelation`: `all`, `mecca`, `meccan`, `median`, `medinan`. `type`: `beginner`, `intermediate`, `advanced`, `other`.
- Booleans: `1`/`0` work everywhere. The words `true`/`false` work only where the request uses the `NormalizesBooleans` trait (Quran chapters, Hadith chapters, courses); elsewhere they give 422.

**Language behaviour differs by area.** Quran and Hadith lists keep items that lack the requested language, with `translations: []`. Courses and lessons leave them out, and a single one returns 404.

### Response shapes

```
/quran/chapters                 {data: [chapter], links, meta, meccan_count, medinan_count}
/quran/…/verses                 {chapter, verses: {data: [verse], links, meta}}
/quran/…/verses/{n}             {chapter, verses: {data: [verse]}}          ← array with one item
/hadith/collections             {data: [collection], links, meta}
/hadith/collections/…/hadiths/{n}  {book, chapter, verses: {data: [hadith]}}   ← from any book of the collection
/hadith/books                   {data: [book], links, meta}
/hadith/books/{b}/chapters      {chapters: {data: [chapter], links, meta}, book}   ← no "book" when minimal=1
/hadith/…/chapters/{c}/hadiths  {book, chapter, verses: {data: [hadith], links, meta}}
/hadith/books/{b}/hadiths       {book, verses: {data: [hadith], links, meta}}   ← also for a book without chapters
/hadith/books/{b}/hadiths/{n}   {book, chapter, verses: {data: [hadith]}}   ← chapter is null when there is none
/courses                        {data: [course], links, meta}
/courses/{slug}                 {data: {…course, modules: [{id, slug, title, lessons: []}]}}
/lessons/{slug}                 {data: {id, slug, course, module, translation, content, references: [], questions: []}}
```

- `minimal=1` items: `id, slug, title, translation, name` (Hadith chapters add `hadith_book_id, chapter_number, hadith_count`).
- Quran and Hadith items have `translations` (an array). Course items have `translation` (one object) plus `arabic_title`.
- `chapter_number` of chapters and hadiths is **text** (`1`, `5B`), as the source writes it, and can repeat inside a book. Use `id` or `slug` to tell chapters apart.
- `hadith_number` is **text** (`1`, `8 a`, `4513, 4514`), can repeat inside a book and can be null. A lookup by number gives the first match. `hadith_chapter_id` is null for a hadith without chapter. `status` is the grading and `graded_by` who gave it.
- A lookup in a collection also finds `8 a` for `8` when there is no plain `8`; a lookup in a book does not. When several books have the number, the book in `book` comes first, then the order of the books.
- Hadiths come in the order of the source (`sort`). Those in a chapter that is switched off are left out.
- A collection has `type, has_books, has_chapters, total_hadith, available_hadith` (from its source) and `book_count` (active books linked here). The same slug can exist in two types.
- A hadith book has `number` (text: `1`, `35b`, `introduction`), `hadith_start`, `hadith_end` and `hadith_count` (the number of the source, or what is imported here when the source does not say) and `collection: {id, type, slug, name}`. The writer is on the collection.
- Switching a collection off hides it from `/hadith/collections` and empties `?collection=`. Its books stay in every other response.
- `questions` of a lesson: only active ones that have the requested language. `correct_option` is the position in `options`, from 0. The references of a lesson bring what the website needs for links: `surah_slug`, `verse_no`, `verse_to`, and `book_slug`, `hadith_id`.
- **A "module" in the API is a row of the `lms_chapters` table.** A "surah" is a `quran_chapters` row.
- Exact fields: `app/Http/Resources/Api/`. Return data through a resource, never a raw model.

### Errors (from `bootstrap/app.php`)

| Status | Body |
|---|---|
| 401, 403, 404, 429 | `{"message": "..."}` |
| 422 | `{"message": "Validation failed.", "errors": {"field": ["..."]}}` |
| 500 | `{"message": "Server error.", "error": null}` (`error` is filled when `APP_DEBUG=true`) |

External clients depend on this contract. Adding a field is safe. Renaming, removing or retyping one, or changing a default, needs the user's approval.

## 9. Database

Parent → child links below cascade on delete unless noted: **deleting a course deletes its chapters, lessons, contents and references.**

```
quran_chapters ─┬─ quran_chapter_translations
                └─ quran_verses ── quran_verse_translations
hadith_collections ─┬─ hadith_collection_translations
                    └─ hadith_books                (restrict: HadithCollectionRepository::destroy() deletes the books first)
hadith_books ─┬─ hadith_book_translations
              ├─ hadith_chapters ─┬─ hadith_chapter_translations
              │                   └─ hadith_verses ── hadith_verse_translations
import_logs → hadith_collections, hadith_books, hadith_chapters, quran_chapters   (one row per run of any import; links set null on delete)
api_refusals, api_blocked_ips   (section 8; api_blocked_ips.created_by → users, set null)
lms_courses ─┬─ lms_course_translations ── author_id → lms_instructors (set null)
             └─ lms_chapters ─┬─ lms_chapter_translations
                              └─ lms_lessons ─┬─ lms_lesson_translations
                                              ├─ lms_lesson_contents            (notes, key_notes, video, audio, review; one per language)
                                              ├─ lms_lesson_references ─┬─ lms_lesson_reference_quran  → quran_chapters   (verse_no to verse_to)
                                              │                         └─ lms_lesson_reference_hadith → hadith_verses
                                              └─ lms_lesson_questions ── lms_lesson_question_translations   (options in the same order in each language)
```

- Quran and Hadith translations store `created_by → users`. A user who created one cannot be hard-deleted; `users` uses soft deletes.
- **Hadith stats** are stored numbers of two kinds. From the source: `hadith_collections.total_hadith` and `available_hadith`, `hadith_books.hadith_count` (null when the source does not say). Imported here, hidden rows included: `hadith_collections.book_count`, `chapter_count` and `imported_hadith_count`, `hadith_books.chapter_count` and `imported_hadith_count`, `hadith_chapters.hadith_count`. Only `HadithCollectionRepository::refreshStats()` writes the imported ones: every import calls it, and so does `hadith-books/reset-counts`. The CMS shows both: "6,678 of 7,276". Visitors and the API get `HadithBook::hadithTotal()`.
- **`auto_hidden`** on collections, books and chapters: after a hadith import, `hideEmpty()` switches off what has no hadiths and sets 1. It switches back on (and sets null) when hadiths arrive, and also through "Reset Counts" (`showFilled()`), which never hides anything. A hidden collection is switched on by an import only when the whole collection was imported without failures. When staff use the switch of such a row it becomes 0, and imports leave it alone. Failed books are not judged.
- **A language of a lesson is online when both `lms_lesson_translations.status` and `lms_lesson_contents.status` are on.** Only `LmsLessonDetailRepository::publish()` and `unpublish()` switch them on and off (`publishMany()`, behind Publish on the lesson list, calls `publish()` for each language to review that has a title and notes; the lesson import with "replace" only switches them off), and `LmsLesson::state($lang)` reads them (`App\Enums\LmsLessonState`: online, to review, not written). References and questions have no language switch: they show in every language that is online. New texts start offline, and so does a new course. `config('app.lesson_languages')` lists the languages of the editor (English, Malayalam, Hindi). Visitors reach a language only when the course and the chapter have a title in it too.
- `lms_lesson_contents.origin` is `claude` for a text that an import wrote and nobody changed. Every change by staff, also to a reference or question, sets `staff` for the whole lesson (`changedByStaff()`), so that an import never overwrites it.
- `lms_lesson_references.translations` is `[{lang, title, text}]`; `title` repeats the English one. `LmsLessonReference::textIn($lang)` reads it.
- Lesson notes and course objectives are HTML. `App\Support\CleanHtml` removes scripts when notes are saved and when the API sends them. Use it for every new HTML field.
- `hadith_chapters.source_key` is the id of the chapter at the source (`1.10`). Sort chapters by `sort`, then `id`, never by `chapter_number`: as text, 10 comes before 2. The same goes for hadiths: `hadith_verses.source_key` is their id at the source (`urn` of sunnah.com), and `hadith_number` is text.
- `hadith_verses.hadith_chapter_id` is null when the book has no chapters. Deleting a chapter keeps its hadiths.
- `quran_verse_translations` repeats `quran_chapter_id` and `number_in_chapter`. Keep them equal to the verse.
- `string()` columns are **191 characters** (`Schema::defaultStringLength(191)`). Use `max:191` in new rules.
- **The Quran, Hadith, import log and user tables are live on a production server (since 2026-12-19): never edit their existing migrations.** This covers `quran_*`, `hadith_*`, `import_logs` and `users`. Every change goes into a new migration file, such as `2026_12_20_100000_add_x_to_hadith_books_table.php`. It must keep the existing rows: give a new column a default or make it nullable, fill it for old rows where needed, and write a `down()`. Never answer such a change with a reset. Report `php artisan migrate --force` for the server and a backup before it (section 2).
- The course tables (`lms_courses`, `lms_chapters`, `lms_lessons`, `lms_lesson_*`, `lms_instructors`) also get new migrations only: the server has courses. They got the prefix in `2026_12_20_120000_rename_lms_tables.php`. In MySQL their foreign keys and indexes keep the old names (`chapters_course_id_foreign`), so drop one by that name, not by its column.
- A migration must also run on SQLite, or every test fails. SQLite cannot drop an indexed column: see `2026_09_05_150000_update_lesson_references_relations.php`.

## 10. Login, roles and permissions

- `/cms/login` is the only login page and refuses customers. `GET /login` redirects there (`routes/auth.php`), and so does a protected page for a signed-out visitor (`redirectGuestsTo` in `bootstrap/app.php`). `/` goes there too. Customers cannot sign in anywhere: their accounts are only rows on the Users screen.
- `users.role` (text) and the spatie role must match. `UserRepository` sets both; always go through it.
- Roles: Developer, Owner, Admin, Customer, Quran Staff, Hadith Admin. "Admin" here is a person's role stored in the database; the panel itself is always called CMS.
- The panel used to live under `/admin`. `routes/web.php` forwards old GET links to `/cms`.
- **Developer and Owner pass every permission check on `cms.*` routes** (`AuthServiceProvider`). To test a permission, use another role.
- `/cms/permissions` is for Developer only.

Permission names are `{action} {entity}`, with actions `view store update active sort delete`. The spelling differs by area, so **copy the exact name from `database/seeders/RolePermissionSeeder.php`**:

| Area | `view` | Other actions |
|---|---|---|
| Quran, Hadith, users, staff, roles, permissions | plural: `view hadith-books` | singular: `update hadith-book` |
| Courses, chapters, lessons | plural: `view courses` | plural: `update courses` |
| Import log (Quran and hadith) | `view import-logs` | none |
| Deleting a hadith collection | – | `delete hadith-collection`, given to no role: Developer and Owner pass anyway |
| API Security (IP addresses) | `view api-security` | `update api-security` (block, unblock), both given to no role: Developer and Owner pass anyway |
| Settings | `view settings` | `update settings` |

The seeder runs only on an empty database. A new permission goes into the seeder only, not into a migration. For a database that is not going to be reset, give the user the SQL, followed by `php artisan permission:cache-reset`.

## 11. CMS screens

- Extend `layouts.cms`; push scripts to the `scripts` stack.
- Components: `<x-cms.page-header>`, `<x-cms.table :headers="[]">`, `<x-cms.modal>`, `<x-cms.button>`, `<x-cms.alert>`, `<x-cms.input>`, `<x-cms.stat-card>` (number cards of the dashboard and Import Logs; the dashboard shows a card only with the `view` permission of its screen), `<x-cms.back-button>` (the only Back button: first in the pill row of a banner, beside `.banner-pill` labels). The four hadith translation screens and the Quran verse one show `<x-cms.translation-list>` at the left (4 columns) and the form at the right (8).
- The Quran Chapters and Verses and the Hadith Collections, Books, Chapters and Verses screens share one design: `<x-cms.list-head>` (title, buttons, stats; `path` gives the links above the title and the back arrow on phones, as in the course outline and lesson editor) and `<x-cms.list>` (filters, table, 10/25/50/100 rows per page; a block per row on a phone) with `<x-cms.row-menu>` (the `…` menu) per row. `App\Enums\HadithSetupState` decides what a collection or book still needs ("Next step"); a finished import in the log counts as done, also when the source had nothing. Reference: `resources/views/cms/hadith/collection.blade.php`. The name of a row opens the next level. Chapters and hadiths also share `<x-cms.hadith-book-filter>` (collection and book) and `<x-cms.hadith-import>` (import dialog).
- Helpers in `public/cms/js/custom.js`: `storeData(data, url, method, table)`, `updateStatus(url, token, table)`, `deleteItem(url, token, table)`, `ajaxError(xhr, fallback)`. For `<x-cms.list>`: `filterRows()` filters and pages by itself from `data-filter` fields (lists that are fully on the page; chapters filter on the server) and remembers filters, page and rows per page in `sessionStorage`, `toggleRow(input, url, token)` saves a switch without a reload. `matchingRows()` gives the rows that match the filters on every page. A filter with `data-scope` also limits the stats marked `count` in `<x-cms.list-head>` (`countRows()`) and stays when a stat is clicked; a filter with `data-follows="course"` offers only the options whose `data-course` is the chosen course (`followFilters()`). Use `ajaxError` in every custom error handler, so users see the field message.
- LMS: `courses/{course}` is the outline with chapters and lessons (there is no chapter screen: `/cms/chapters` forwards to it), `lessons` the list of all lessons with their state, `lessons/{lesson}/manage` the editor. `<x-cms.lms-titles-modal>` with `openTitles({...})` edits titles and web address of a course, chapter or lesson, `<x-cms.lms-lesson-state>` shows the state of a language. Helpers: `saveChange(url, method, data)` sends JSON and loads the page again, `moveItem(button, step)` moves a row inside `[data-sort-list]`, `removeItem(button)` asks and deletes.
- `toggleActive(url)` is defined in `layouts/cms.blade.php` and calls `updateStatus`.
- Ask with `await ask({title, text, button, danger})` from `custom.js`, never with `confirm()` or `alert()` of the browser.
- Hide buttons with `@can('update courses')`, and protect the controller too. `@can` alone protects nothing.
- Tab title and icons: `layouts/partials/cms-head.blade.php` gives `Page name | Al-Athar CMS`. `<x-cms.page-header>` and `<x-cms.list-head>` set the name from their `title`; a page without them, or that needs another name, sets `@section('title', '...')` above its content (the first one wins).
- Menu: `app/Support/CmsMenu.php` is the only list of menu items, with the roles and permissions that show them. The sidebar and, up to 1024px, the tabs (`tab`), the page buttons and the "More" sheet come from it. A new screen gets one line there, and in `ROUTES` when it has extra route names.
- Phones: `public/cms/css/mobile.css` makes the CMS an app (top bar with the page name and a back arrow from the last link in the breadcrumb of `<x-cms.page-header>`, tabs, dialogs from the bottom). `labelCells()` in `custom.js` puts the column names on the cells of every DataTable, so rows show as blocks: give each column a heading. `public/cms/manifest.json` makes it installable; there is no service worker, so nothing works offline.
- Fonts: Roboto, with Noto Sans Malayalam and Noto Sans Devanagari for their letters (`--bs-font-sans-serif` in `theme.css`, loaded in both layouts). Put `lang` on a text or field in another language: `theme.css` then gives Malayalam and Hindi taller lines.
- Colours: `public/cms/css/theme.css` holds the desert palette of the website (`--desert-*`, same names and values as `isp-web/src/styles/global.css`) and puts it over the purchased `style.css` and `style-preset.css`, which stay unchanged. It belongs to `<body data-pc-preset="desert">` in both CMS layouts. In views use the variables (`var(--desert-dune)`, `var(--desert-banner)` for a dark banner) or the Bootstrap classes, no own hex colours. No white text on `--desert-gold` (contrast too low): use `--desert-gold-dark` or `--desert-terracotta`. If the palette of the website changes, change this file too.
- Select boxes: write a normal `<select class="form-select">`. `selectBox()` in `custom.js` puts a button and a list in front of it, with a search field from 9 choices. The real select keeps the value, so `name`, `onchange`, `.val()` and changed options work as always, and nothing else has to be called. A filter gets `data-label="Status"` (shown as "Status: All") and an empty first option; a field with a `<label>` does not. `form-select-sm` and `multiple` stay plain.
- Assets in `public/cms` are plain files with no build step. The project has no Vite, Tailwind or npm.
- The imports of Quran chapters, hadith collections, books and lessons run at once and answer with `status`, `message`, `warnings`. The imports of Quran verses, hadith chapters and hadiths run in the background and answer 202 with `message` and `log_id`; the dialog then opens Import Logs, where staff click Reload to see the progress. `runImport(button)` in `custom.js` starts any import from a button (`data-import`, `data-choice`, `data-after`, `data-confirm`); `importAll(button)` runs all such buttons of a window one after the other (Import lessons). `importOne(button)` does it for one collection from the details in Import Logs and shows the answer in its place. `resetCounts(button)` is behind "Reset Counts" beside the Hadith title of the dashboard: it posts to `hadith-books/reset-counts`. The Quran has no stored counts, so it has no such button.

**Language:** `SetLocale` uses `session('lang')`, default `ml`, on CMS pages. No screen changes it; `users.lang` does. The API ignores it and uses `?translation=`.

## 12. Data sources

| Data | Source | Code |
|---|---|---|
| Courses, chapters, lessons | Files in `database/courses`, imported in the CMS per course | `LmsLessonImportService` + `app/Services/Lms` |
| Hadith collections, books and chapters | Chosen in the CMS: `sunnah` = api.sunnah.com (`SUNNAH_API_KEY`), `hadith` = hadithapi.com (`HADITH_API_KEY`), `other` = `database/hadees/*.json` | `HadithCollectionImportService`, `HadithBookImportService`, `HadithChapterImportService`, `HadithVerseImportService` + one `CollectionSource` class per type in `app/Services/HadithCollection` |
| Quran | Imported in the CMS from api.alquran.cloud, no key | `QuranChapterImportService`, `QuranVerseImportService` + `app/Services/Quran` |

`DatabaseSeeder` runs roles and users. Quran, hadith and course data have no seeder.

Quran: staff run **Import Chapters → Import Verses** (all chapters or one).

- `services.quran` holds the URL and one edition (translator) per language. One request brings a chapter in every language; 5 chapters are requested at a time.
- `quran_chapters.id` is the chapter number and `quran_verses.id` the verse number in the whole Quran.
- Staff choose the languages of a verse import (`import_logs.languages`, null = all). Arabic is always requested, because a new verse needs it; existing Arabic texts change only when Arabic was chosen.
- Importing again refreshes texts, also those that staff edited. Switches, slugs and the Malayalam chapter names (`ChapterNames`, not from the source) stay.
- The source puts the Bismillah before verse 1 of every chapter but 9. `QuranSource` removes it, except in chapter 1 where it is a verse.
- A chapter with a wrong number of Arabic verses counts as failed; a missing translation is only a note in the log.

Hadith: staff fill it in the CMS: **Import Collections → Import Books → Import Chapters → Import Hadiths** (one collection, or all of a source; chapters and hadiths also one book). hadithapi.com calls a collection a "book" and a book a "chapter"; the JSON files also call a book a "chapter". `HadithApiSource` and `JsonFileSource` translate that.

- A book is recognised by collection + `number`, as the source writes it. Its slug is `{type}-{collection}-{number}`. API ids are not used as our ids.
- Importing again refreshes names and counts. Priority (`sort` for chapters), slug and the active switch belong to staff. The one exception is `auto_hidden` (section 9).
- Only sunnah.com has chapters inside a book. The import runs for every source, but saves nothing for a book without chapters. A chapter is recognised by book + `source_key`, because numbers repeat; its slug is that key (`1-10`).
- Chapters and hadiths share `HadithPerBookImportService`: 5 books are requested at a time (`ApiService::getMany`), each book is saved by itself, and the import stops after 5 failed books in a row. `queue()` creates the log and starts `App\Jobs\RunImport`; the job calls `perform()`, as described under "Background steps". Without a running queue worker an import stays on "Waiting", and Import Logs shows the command. The same import of one source cannot be started twice (422).
- A hadith is recognised by book + `source_key`. Its chapter is found by the `source_key` of the chapter: without that chapter it is saved with a warning, and importing again links it. Importing again refreshes texts and gradings; the active switch, and fields that the source never fills, belong to staff.
- hadithapi.com allows 60 requests per minute. `ApiService` waits after a 429 and repeats only the refused requests, for every source.
- hadithapi.com: at most 200 hadiths per page (more silently gives 25), `chapter=0` is ignored and gives the whole collection, and 404 means that a book has no hadiths.
- An import never removes anything. A collection is deleted with Delete in its `…` menu, with everything below it. That is refused (422) while an import of its source is busy or while lessons refer to its hadiths. If the source still lists the collection, Import Collections brings it back.
- `CollectionTexts` holds Arabic and Malayalam names, writers and descriptions. They only fill empty fields. A source can have its own slug for a collection (`bukhari`, not `sahih-bukhari`): add such a slug to `SAME_AS` there, not a second copy of the texts.

Lessons: **`database/courses/README.md` holds the rules for writing them. Read it before you write or change a lesson.** In short: references only from the Quran, sunnah.com and type Other (`LmsLessonSources::HADITH_TYPES`, also used by the hadith search of the lesson editor); never quote a verse or hadith, give its address and a few of its words; only Sahih and Hasan; only the Quran and the sunnah, no schools, and every rule names its source in brackets, "(Quran 5:6)", "(al-Bukhari 135)", which `lessons:check` matches against the references (`LmsCitations`); English is required, Malayalam and Hindi can follow (a started language must be complete); doubts go into `check`.

- `php artisan lessons:search "topic"` finds verses and hadiths with their address, `php artisan lessons:check {course}` checks the files against the database. The import runs the same check and leaves out a lesson with a problem.
- The import adds what is missing in the outline, with the course switched off, and brings in texts as hidden drafts (`origin` = `claude`). Importing again replaces only drafts that nobody edited, reviewed or published. References and quiz are replaced only when this is true for every language, because they have no switch of their own. With "Replace published texts" (`replace=1`) a lesson whose texts all have `origin` = `claude`, in languages the file still has, and whose file notes or key points changed, is first set offline and unreviewed (`backToReview()`), then replaced like a draft.
- Courses, chapters and lessons are recognised by slug. A slug in the files must stay as it is.

**Import log:** every import runs inside `ImportLogService::run()` (at once) or `queue()` and `perform()` (background), the only place that writes `import_logs`. The screen is `/cms/import-logs` (its own menu item). A new import adds a case to `ImportType` (and `ImportSource` for a new source) and returns `status`, `message`, `warnings`, `new_count`, `updated_count`, `skipped_count`, `results` (per collection or Quran chapter). Start a warning with `Hadith #12: `, `Page 3: `, `Collection "Name": `, `Chapter "2": ` (Quran), `Lesson "Title": ` or `Book "bukhari 65": ` and the log groups equal reasons. Imports with parts call `addProgress()` (background) or `partDone()` / `partFailed()` (at once). Only "Check again" for books (`check=1`) removes its log, with `discard()`, when nothing was found and nothing failed.

**Background steps:** an import in the queue works for `queue.import_step_seconds` (240), and then queues its next step, because shared hosting cuts off long processes. A step skips what is in `done_parts` and `failed_parts`, and `perform()` returns null while work is left. So keep nothing in variables between groups: `addProgress()` writes the parts with their counts and notes into the log after each group. A step that was cut off is repeated after `retry_after` (1200 s), at most 3 times. Keep this order: `RunImport::LOCK_SECONDS` < `retry_after` < `ImportLog::STALE_AFTER_MINUTES`.

On shared hosting a cron job every minute replaces the worker. `--max-time` ends the process after a step:

```bash
/usr/bin/php /home/USERNAME/domains/DOMAIN/public_html/artisan queue:work --stop-when-empty --max-time=240 --timeout=0 --memory=512
```

**New collection source:** add a case to `HadithCollectionType` and `ImportSource`, write a class that implements `CollectionSource`, and add it to `HadithCollectionImportService::source()`. Nothing else changes.

**New JSON collection:** put the file in `database/hadees`, named after the slug of its English title. It then appears under type Other. Optional texts go into `CollectionTexts`.

API URLs and keys live in `.env` and are read through `config/services.php`.

## 13. Checklists

**New CMS entity**
1. New migration file, with its unique keys
2. Model: `$fillable`, `$casts`, relations, `scopeActive`
3. Interface + repository, bound in `RepositoryServiceProvider`
4. `Requests/{Entity}/StoreRequest.php`, with a rule for every unique key
5. Permissions: seeder, and SQL for an existing database (section 10)
6. Controller, routes, view, sidebar link in `resources/views/layouts/cms.blade.php`
7. Tests: create, update, status, duplicate → 422, missing permission → 403

**New field**
1. New migration file (live tables: section 9) → `$fillable` / `$casts` → `StoreRequest` (a field without a rule is **silently dropped**)
2. `select([...])` lists in the repository **and** in model relations
3. Admin form and table; API resource if public
4. Test

**New API endpoint**
1. Route in `routes/api.php` inside the `v1` group
2. `GetXRequest` → `Api\XController` → `XService` → interface method → `XResource`
3. Eager-load everything the resource reads
4. Test the exact JSON structure, plus 404 and 422
5. Add it to section 8

**Before you finish**
- The owner was asked before any test ran (section 2). The report says which tests ran and passed, or that none were run
- The report names any database command the user still has to run
- `php artisan route:list` runs without error
- No `env()` outside `config/`, and no new queries or inline `validate()` in controllers

## 14. Keep this file true

| You changed | Update |
|---|---|
| An API route, parameter, default or field | Section 8 |
| A table or unique key | Sections 6, 7, 9 |
| A permission or role | Section 10 |
| A shared helper or component | Section 11 |
| The pattern itself | Sections 4, 5 and every module, not just one |
| Fixed a known issue | Remove it from section 15 |

## 15. Known issues

Do not fix these silently. Each changes behaviour someone may rely on, so ask the user first.

**API and data**
- **Lesson slugs** are unique per chapter, but `/lessons/{slug}` searches all lessons and returns the first match. Live data already has repeats (`meaning-of-fiqh`, `sources-of-islamic-law`).
- Some older rules allow `max:255` on 191-character columns. A longer value gives a 500.

**CMS**
- `Staff/StoreRequest` accepts any existing role, including `Developer` and `Owner`. The form does not offer them, but a user with `store staff` or `update staff` could send one and gain full access.
- `users/{user}` and `staffs/{staff}` accept any user id, so one screen can edit the other's users.
- `courses/sort` works, but no screen uses it. The unused `sortData()` helper sends `{order: [{id, position}]}`, while the endpoints expect `[{id, sort}]`, as `moveItem()` does.
- The seeded permissions `courses-translation`, `chapters-translation` and `lessons-translation` are unused: titles and texts need `update courses`, `update chapters` or `update lessons`, publishing needs `active lessons`.
- `SetLocale` and the sidebar mention roles that are never seeded (`topic staff`, `hadith staff`, `quran staff`).

**Leftovers**
- Unused: parts of `app/Helper.php`, the `razorpay` package.
- `UserSeeder` creates accounts with a shared default password. Change them on any public server.
