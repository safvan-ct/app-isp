@extends('layouts.cms')

@php
    use App\Enums\LmsLessonState;

    $chapter = $lesson->chapter;
    $course = $chapter->course;
    $title = $lesson->displayTitle();
    $translation = $lesson->allTranslations->firstWhere('lang', $lang);
    $content = $lesson->allContents->firstWhere('lang', $lang);
    $canEdit = Auth::user()->can('update lessons');
    $languageName = fn($lang) => config("app.languages.{$lang}");
    $isWeak = fn($grading) => $grading && !preg_match('/^(sahih|hasan)/i', $grading);
@endphp

@push('styles')
    <style>
        .lesson-editor .nav-tabs .nav-link {
            font-weight: 600;
            color: var(--desert-muted);
        }

        .lesson-editor .nav-tabs .nav-link.active {
            color: var(--desert-terracotta);
        }

        .editor-card {
            background: #fff;
            border: 1px solid var(--desert-dune);
            border-radius: 10px;
            padding: 1.25rem;
            margin-bottom: 1rem;
        }

        .language-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem 1rem;
        }

        .language-row+.language-row {
            border-top: 1px solid var(--desert-line);
            margin-top: 0.75rem;
            padding-top: 0.75rem;
        }

        .reference-list {
            background: #fff;
            border: 1px solid var(--desert-dune);
            border-radius: 10px;
            margin-bottom: 1.5rem;
        }

        .reference-row {
            display: grid;
            grid-template-columns: 1.25rem repeat(var(--languages), minmax(0, 1fr)) 12rem 2.75rem;
            gap: 0.5rem 1.25rem;
            align-items: start;
            padding: 1rem 1rem 1rem 1.25rem;
        }

        .reference-row+.reference-row {
            border-top: 1px solid var(--desert-line);
        }

        .reference-number {
            color: var(--desert-muted);
            font-weight: 600;
        }

        .reference-text h3 {
            margin: 0 0 0.25rem;
            font-size: 1rem;
            font-weight: 700;
            line-height: 1.6;
            color: var(--desert-night);
        }

        .reference-text p {
            margin: 0;
            color: var(--desert-muted);
            overflow-wrap: anywhere;
        }

        .reference-sources {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .source-button {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.35rem 0.7rem;
            border: 1px solid var(--desert-dune);
            border-radius: 8px;
            background: var(--desert-sand-soft);
            color: var(--desert-terracotta-dark);
            font-size: 0.9rem;
            font-weight: 600;
            text-align: left;
        }

        .source-button:hover {
            border-color: var(--desert-terracotta);
            color: var(--desert-terracotta-dark);
        }

        .source-button.has-problem {
            border-color: var(--bs-danger);
            color: var(--bs-danger);
        }

        .reference-row .dropdown {
            justify-self: end;
        }

        .source-part+.source-part {
            border-top: 1px solid var(--desert-line);
            margin-top: 1rem;
            padding-top: 1rem;
        }

        .source-part .arabic {
            font-family: 'Amiri', serif;
            font-size: 1.45rem;
            line-height: 2;
            color: var(--desert-night);
        }

        @media (max-width: 1199.98px) {
            .reference-row {
                position: relative;
                grid-template-columns: 1.25rem minmax(0, 1fr);
                padding-right: 3.5rem;
            }

            .reference-text,
            .reference-sources {
                grid-column: 2;
            }

            .reference-row .dropdown {
                position: absolute;
                top: 0.65rem;
                right: 0.75rem;
            }
        }

        .source-text {
            border: 1px solid var(--desert-line);
            border-radius: 8px;
            background: var(--desert-sand-soft);
            padding: 0.85rem 1rem;
            margin-top: 0.75rem;
            color: var(--desert-night);
        }

        .source-text .arabic {
            font-family: 'Amiri', serif;
            font-size: 1.35rem;
            line-height: 2;
            margin: 0.5rem 0;
        }

        .source-text p:last-child {
            margin-bottom: 0;
        }

        .source-text .long-text {
            max-height: 260px;
            overflow: auto;
            white-space: pre-line;
        }

        .quiz-options {
            list-style: none;
            margin: 0.5rem 0 0;
            padding: 0;
        }

        .quiz-options li {
            padding: 0.2rem 0;
        }

        .lesson-editor .ck-editor__editable_inline {
            min-height: 320px;
        }
    </style>
@endpush

@section('content')
    <div class="list-page lesson-editor">
        <x-cms.list-head :title="$title" :path="['Courses' => route('cms.courses.index'), $course->displayTitle() => route('cms.courses.show', $course)]" />

        {{-- Online or not, for each language --}}
        <div class="editor-card mt-3">
            @foreach ($languages as $code)
                @php
                    $state = $lesson->state($code);
                    $written = $lesson->allContents->firstWhere('lang', $code);
                    $untitled = array_keys(array_filter(['course' => $course, 'chapter' => $chapter],
                        fn($item) => !$item->allTranslations->where('lang', $code)->where('status', true)->value('title')));
                @endphp
                <div class="language-row">
                    <x-cms.lms-lesson-state :lesson="$lesson" :lang="$code" />
                    <span class="text-muted small flex-grow-1">
                        @if ($state === LmsLessonState::ONLINE && $written->reviewed_at)
                            Published by {{ $written->reviewer?->name ?? 'somebody' }}, {{ $written->reviewed_at->format('j M Y') }}
                        @elseif ($written?->origin === 'claude')
                            Written by Claude. Please read everything before you publish it.
                        @endif
                        @if ($state !== LmsLessonState::MISSING && $untitled)
                            <span class="d-block text-danger">Visitors cannot open it in {{ $languageName($code) }} yet: the {{ implode(' and the ', $untitled) }}
                                {{ count($untitled) > 1 ? 'have' : 'has' }} no {{ $languageName($code) }} title that is switched on.</span>
                        @endif
                    </span>
                    @can('active lessons')
                        @if ($state === LmsLessonState::ONLINE)
                            <button type="button" class="btn btn-sm btn-outline-secondary"
                                onclick="saveChange('{{ route('cms.lessons.languages.unpublish', [$lesson, $code]) }}', 'PATCH')">Take offline</button>
                        @elseif ($state === LmsLessonState::REVIEW)
                            <button type="button" class="btn btn-sm btn-primary"
                                onclick="publish('{{ route('cms.lessons.languages.publish', [$lesson, $code]) }}', '{{ $languageName($code) }}')">Publish {{ $languageName($code) }}</button>
                        @endif
                    @endcan
                </div>
            @endforeach
            @if (!$lesson->status || !$chapter->status || !$course->status)
                <p class="text-muted small mb-0 mt-3">
                    Visitors do not see this lesson yet, because the {{ !$course->status ? 'course' : (!$chapter->status ? 'chapter' : 'lesson') }} is hidden.
                </p>
            @endif
        </div>

        <ul class="nav nav-tabs mb-3" role="tablist">
            @foreach (['text' => 'Lesson', 'references' => "References ({$lesson->allReferences->count()})", 'quiz' => "Quiz ({$lesson->questions->count()})"] as $tab => $label)
                <li class="nav-item" role="presentation">
                    <button type="button" class="nav-link {{ $loop->first ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#tab-{{ $tab }}"
                        data-tab="{{ $tab }}" role="tab">{{ $label }}</button>
                </li>
            @endforeach
        </ul>

        <div class="tab-content">
            {{-- Lesson --}}
            <div class="tab-pane fade show active" id="tab-text" role="tabpanel">
                <form id="lessonForm" class="editor-card">
                    <div class="btn-group mb-3" role="group" aria-label="Language">
                        @foreach ($languages as $code)
                            <a class="btn btn-sm {{ $code === $lang ? 'btn-primary' : 'btn-outline-primary' }}"
                                href="{{ route('cms.lessons.manage', ['lesson' => $lesson, 'lang' => $code]) }}"
                                @if ($code === $lang) aria-current="true" @endif>{{ $languageName($code) }}</a>
                        @endforeach
                    </div>

                    <fieldset @disabled(!$canEdit)>
                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="title">Title</label>
                            <input type="text" class="form-control" id="title" value="{{ $translation?->title }}" maxlength="191" lang="{{ $lang }}" dir="auto" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="desc">Short description</label>
                            <textarea class="form-control" id="desc" rows="2" maxlength="2000" lang="{{ $lang }}" dir="auto">{{ $translation?->desc }}</textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="notes">Notes</label>
                            <textarea class="form-control" id="notes" rows="12" lang="{{ $lang }}" dir="auto">{{ $content?->notes }}</textarea>
                        </div>

                        <div class="mb-3">
                            <span class="form-label fw-semibold d-block">Key points</span>
                            <div id="keyNotes"></div>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addKeyNote()">Add key point</button>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="video_url">Video link</label>
                                <input type="url" class="form-control" id="video_url" value="{{ $content?->video_url }}" maxlength="191"
                                    placeholder="https://www.youtube.com/watch?v=...">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="audio_url">Audio link (MP3)</label>
                                <input type="url" class="form-control" id="audio_url" value="{{ $content?->audio_url }}" maxlength="191"
                                    placeholder="https://.../lesson.mp3">
                            </div>
                        </div>
                    </fieldset>

                    @if ($canEdit)
                        <button type="submit" class="btn btn-primary mt-4">Save {{ $languageName($lang) }}</button>
                    @endif
                </form>
            </div>

            {{-- References --}}
            <div class="tab-pane fade" id="tab-references" role="tabpanel">
                @if ($canEdit)
                    <button type="button" class="btn btn-primary mb-3" onclick="openReference()">Add reference</button>
                @endif

                <div class="reference-list" style="--languages: {{ count($languages) }}">
                    @forelse ($lesson->allReferences as $reference)
                        @php
                            // What a button says and opens. "problem" is for a source that should not be published like this.
                            $sources = [
                                ...$reference->quranReferences->map(fn($quran) => [
                                    'id' => "verse-{$quran->id}",
                                    'label' => "Quran {$quran->address()}",
                                    'place' => $quran->surah->displayName(),
                                    'texts' => $verses[$quran->id]->map(fn($verse) => [
                                        'number' => $quran->verse_to ? "{$verse->quran_chapter_id}:{$verse->number_in_chapter}" : null,
                                        'arabic' => $verse->text,
                                        'meanings' => collect($languages)->mapWithKeys(fn($code) => [$code => $verse->translations->firstWhere('lang', $code)?->text])->filter(),
                                    ]),
                                    'problem' => $verses[$quran->id]->count() === ($quran->verse_to ?? $quran->verse_no) - $quran->verse_no + 1 ? null : 'Not found',
                                    'remove' => route('cms.lessons.verses.destroy', $quran),
                                    'question' => 'Remove this verse from the reference?',
                                ]),
                                ...$reference->hadithReferences->map(fn($link) => [
                                    'id' => "hadith-{$link->id}",
                                    'label' => trim("{$link->hadithVerse->book->collection->name} {$link->hadithVerse->hadith_number}"),
                                    'place' => "{$link->hadithVerse->book->name}, {$link->hadithVerse->book->collection->type->label()}",
                                    'grading' => $link->hadithVerse->status,
                                    'texts' => [[
                                        'number' => null,
                                        'arabic' => $link->hadithVerse->text,
                                        'meanings' => collect(['en' => $link->hadithVerse->translations->firstWhere('lang', 'en')?->text])->filter(),
                                    ]],
                                    'problem' => !$link->hadithVerse->status ? 'No grading' : ($isWeak($link->hadithVerse->status) ? $link->hadithVerse->status : null),
                                    'remove' => route('cms.lessons.hadiths.destroy', $link),
                                    'question' => 'Remove this hadith from the reference?',
                                    'translate' => true,
                                ]),
                            ];
                        @endphp
                        <article class="reference-row">
                            <span class="reference-number">{{ $loop->iteration }}</span>

                            @foreach ($languages as $code)
                                @php $text = collect($reference->translations)->firstWhere('lang', $code); @endphp
                                <div class="reference-text" lang="{{ $code }}" dir="auto">
                                    @if (!empty($text['title']) || !empty($text['text']))
                                        <h3>{{ $text['title'] ?? $reference->title }}</h3>
                                        <p>{{ $text['text'] ?? '' }}</p>
                                    @else
                                        <p>{{ $languageName($code) }}: not written</p>
                                    @endif
                                </div>
                            @endforeach

                            <div class="reference-sources">
                                @foreach ($sources as $source)
                                    <button type="button" class="source-button {{ $source['problem'] ? 'has-problem' : '' }}" data-source="{{ $source['id'] }}"
                                        aria-haspopup="dialog" onclick="openSource(this)">
                                        @if ($source['problem'])
                                            <i class="ti ti-alert-triangle" aria-hidden="true"></i>
                                        @endif
                                        {{ $source['label'] }}{{ $source['problem'] ? ": {$source['problem']}" : '' }}
                                        <i class="ti ti-arrows-maximize" aria-hidden="true"></i>
                                    </button>
                                    <template id="{{ $source['id'] }}">
                                        <header data-label="{{ $source['label'] }}" data-remove="{{ $source['remove'] }}" data-question="{{ $source['question'] }}">
                                            {{ $source['place'] }}
                                            @isset($source['grading'])
                                                <span class="badge ms-1 {{ $source['problem'] ? 'bg-light-danger text-danger' : 'bg-light-success text-success' }}">{{ $source['grading'] }}</span>
                                            @endisset
                                        </header>
                                        @if ($source['problem'] === 'Not found')
                                            <p class="text-danger">This verse is not in the database or is hidden.</p>
                                        @elseif ($source['problem'] === 'No grading')
                                            <p class="text-danger">This hadith has no grading.</p>
                                        @endif
                                        @foreach ($source['texts'] as $text)
                                            <div class="source-part">
                                                @if ($text['number'])
                                                    <strong>{{ $text['number'] }}</strong>
                                                @endif
                                                <p class="arabic" dir="rtl" lang="ar">{{ $text['arabic'] }}</p>
                                                @foreach ($text['meanings'] as $code => $meaning)
                                                    <p lang="{{ $code }}">{{ $meaning }}</p>
                                                @endforeach
                                            </div>
                                        @endforeach
                                        @isset($source['translate'])
                                            <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                                                <span class="text-muted"><i class="ti ti-language" aria-hidden="true"></i> Google Translate</span>
                                                @foreach (array_diff($languages, $text['meanings']->keys()->all()) as $code)
                                                    <button type="button" class="btn btn-sm btn-outline-primary" data-translate="{{ $code }}" aria-pressed="false"
                                                        onclick="translateHadith(this)">{{ $languageName($code) }}</button>
                                                @endforeach
                                            </div>
                                            <div class="mt-3" data-translated aria-live="polite"></div>
                                        @endisset
                                    </template>
                                @endforeach

                                @if ($reference->source_url)
                                    <a class="source-button" href="{{ $reference->source_url }}" target="_blank" rel="noopener noreferrer" title="{{ $reference->source_url }}">
                                        {{ Str::after(parse_url($reference->source_url, PHP_URL_HOST) ?: 'Link', 'www.') }} <i class="ti ti-external-link" aria-hidden="true"></i>
                                    </a>
                                @endif

                                @if ($canEdit && !$sources)
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-quran="{{ route('cms.lessons.verses.store', $reference) }}"
                                        data-hadith="{{ route('cms.lessons.hadiths.store', $reference) }}" onclick="openSearch(this)">Add verse or hadith</button>
                                @endif
                            </div>

                            @if ($canEdit)
                                <x-cms.row-menu :label="$reference->title">
                                    <li><button type="button" class="dropdown-item"
                                            onclick="openReference({{ Js::from(['url' => route('cms.lessons.references.update', $reference), 'texts' => collect($reference->translations)->keyBy('lang'), 'title' => $reference->title, 'source_url' => $reference->source_url]) }})">Edit</button></li>
                                    <li><button type="button" class="dropdown-item" data-quran="{{ route('cms.lessons.verses.store', $reference) }}"
                                            data-hadith="{{ route('cms.lessons.hadiths.store', $reference) }}" onclick="openSearch(this)">Add verse or hadith</button></li>
                                    <li><button type="button" class="dropdown-item text-danger" data-url="{{ route('cms.lessons.references.destroy', $reference) }}"
                                            data-question="Remove this reference with its verses and hadiths?" onclick="removeItem(this)">Remove</button></li>
                                </x-cms.row-menu>
                            @endif
                        </article>
                    @empty
                        <div class="text-center text-muted py-5">No references yet.</div>
                    @endforelse
                </div>
            </div>

            {{-- Quiz --}}
            <div class="tab-pane fade" id="tab-quiz" role="tabpanel">
                @if ($canEdit)
                    <button type="button" class="btn btn-primary mb-3" onclick="openQuestion()">Add question</button>
                @endif

                @forelse ($lesson->questions as $question)
                    <article class="editor-card">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <h3 class="h6 fw-bold mb-0">Question {{ $loop->iteration }}</h3>
                            @if ($canEdit)
                                <x-cms.row-menu label="question {{ $loop->iteration }}">
                                    <li><button type="button" class="dropdown-item"
                                            onclick="openQuestion({{ Js::from(['url' => route('cms.lessons.questions.update', $question), 'correct' => $question->correct_option, 'texts' => $question->translations->keyBy('lang')->map->only('question', 'options', 'explanation')]) }})">Edit</button></li>
                                    <li><button type="button" class="dropdown-item text-danger" data-url="{{ route('cms.lessons.questions.destroy', $question) }}"
                                            data-question="Remove this question?" onclick="removeItem(this)">Remove</button></li>
                                </x-cms.row-menu>
                            @endif
                        </div>
                        <div class="row g-3">
                            @foreach ($languages as $code)
                                @php $text = $question->translations->firstWhere('lang', $code); @endphp
                                <div class="col-lg" lang="{{ $code }}">
                                    <span class="text-muted small">{{ $languageName($code) }}</span>
                                    @if ($text)
                                        <p class="fw-semibold mb-0" dir="auto">{{ $text->question }}</p>
                                        <ul class="quiz-options">
                                            @foreach ($text->options as $option)
                                                <li class="{{ $loop->index === $question->correct_option ? 'text-success fw-semibold' : '' }}" dir="auto">
                                                    <i class="ti {{ $loop->index === $question->correct_option ? 'ti-circle-check' : 'ti-circle' }}" aria-hidden="true"></i>
                                                    {{ $option }}
                                                    @if ($loop->index === $question->correct_option)
                                                        <span class="visually-hidden">(right answer)</span>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                        @if ($text->explanation)
                                            <p class="text-muted small mb-0 mt-2" dir="auto">{{ $text->explanation }}</p>
                                        @endif
                                    @else
                                        <p class="text-muted mb-0">Not written.</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </article>
                @empty
                    <div class="editor-card text-center text-muted py-5">No questions yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- The text of a verse or hadith, from its <template> --}}
    <div class="modal fade" id="sourceModal" tabindex="-1" aria-labelledby="sourceHeading" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 pb-0 pt-4 px-4">
                    <div>
                        <h4 class="modal-title fw-bold text-dark" id="sourceHeading"></h4>
                        <div class="text-muted" id="sourcePlace"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4" id="sourceBody"></div>
                <div class="modal-footer border-0 pt-0 pb-4 px-4">
                    @if ($canEdit)
                        <button type="button" class="btn btn-link text-danger px-0 me-auto" id="sourceRemove" onclick="removeSource(this)">Remove</button>
                    @endif
                    <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    @if ($canEdit)
        {{-- Reference: title and explanation in each language --}}
        <div class="modal fade" id="referenceModal" tabindex="-1" aria-labelledby="referenceHeading" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                <form id="referenceForm" class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-0 pb-0 pt-4 px-4">
                        <h4 class="modal-title fw-bold text-dark" id="referenceHeading">Reference</h4>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-4">
                            @foreach ($languages as $code)
                                <div class="col-md" data-language="{{ $code }}">
                                    <label class="form-label fw-semibold" for="ref_title_{{ $code }}">{{ $languageName($code) }} title</label>
                                    <input type="text" class="form-control mb-3" id="ref_title_{{ $code }}" data-part="title" maxlength="191" lang="{{ $code }}" dir="auto">
                                    <label class="form-label fw-semibold" for="ref_text_{{ $code }}">{{ $languageName($code) }} explanation</label>
                                    <textarea class="form-control" id="ref_text_{{ $code }}" data-part="text" rows="5" maxlength="5000" lang="{{ $code }}" dir="auto"></textarea>
                                </div>
                            @endforeach
                        </div>
                        <label class="form-label fw-semibold mt-3" for="ref_source">Link to a book or page (optional)</label>
                        <input type="url" class="form-control" id="ref_source" maxlength="500" placeholder="https://">
                    </div>
                    <div class="modal-footer border-0 pt-0 pb-4 px-4">
                        <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary rounded-3 px-4">Save</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Search in our Quran and hadiths --}}
        <div class="modal fade" id="searchModal" tabindex="-1" aria-labelledby="searchHeading" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-0 pb-0 pt-4 px-4">
                        <h4 class="modal-title fw-bold text-dark" id="searchHeading">Add verse or hadith</h4>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <form id="searchForm">
                            <div class="btn-group mb-3" role="group" aria-label="Where to search">
                                <input type="radio" class="btn-check" name="search_in" id="in_quran" value="quran" checked>
                                <label class="btn btn-outline-primary" for="in_quran">Quran</label>
                                <input type="radio" class="btn-check" name="search_in" id="in_hadith" value="hadith">
                                <label class="btn btn-outline-primary" for="in_hadith">Hadith</label>
                            </div>
                            <div class="input-group">
                                <input type="search" class="form-control" id="searchText" minlength="2" maxlength="100" required aria-label="Search">
                                <button type="submit" class="btn btn-primary">Search</button>
                            </div>
                        </form>
                        <div id="searchResults" aria-live="polite"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Question: all languages side by side, with the same right answer --}}
        <div class="modal fade" id="questionModal" tabindex="-1" aria-labelledby="questionHeading" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                <form id="questionForm" class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-0 pb-0 pt-4 px-4">
                        <h4 class="modal-title fw-bold text-dark" id="questionHeading">Question</h4>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3 mb-3">
                            @foreach ($languages as $code)
                                <div class="col-md">
                                    <label class="form-label fw-semibold" for="question_{{ $code }}">{{ $languageName($code) }} question</label>
                                    <textarea class="form-control" id="question_{{ $code }}" rows="2" maxlength="1000" lang="{{ $code }}" dir="auto"></textarea>
                                </div>
                            @endforeach
                        </div>

                        <span class="form-label fw-semibold d-block">Answers: 2 to 4. Mark the right one.</span>
                        @for ($i = 0; $i < 4; $i++)
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <input type="radio" class="form-check-input flex-shrink-0 mt-0" name="correct" value="{{ $i }}" aria-label="Answer {{ $i + 1 }} is right">
                                <div class="row g-2 flex-grow-1">
                                    @foreach ($languages as $code)
                                        <div class="col-md">
                                            <input type="text" class="form-control" data-option="{{ $code }}" maxlength="500" lang="{{ $code }}" dir="auto"
                                                placeholder="{{ $languageName($code) }}" aria-label="Answer {{ $i + 1 }} in {{ $languageName($code) }}">
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endfor

                        <div class="row g-3 mt-1">
                            @foreach ($languages as $code)
                                <div class="col-md">
                                    <label class="form-label fw-semibold" for="explanation_{{ $code }}">{{ $languageName($code) }} explanation</label>
                                    <textarea class="form-control" id="explanation_{{ $code }}" rows="2" maxlength="2000" lang="{{ $code }}" dir="auto"></textarea>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0 pb-4 px-4">
                        <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary rounded-3 px-4">Save</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="https://cdn.ckeditor.com/ckeditor5/40.0.0/classic/ckeditor.js"></script>
    <script>
        const languages = {{ Js::from($languages) }};
        let notesEditor = null;
        let hasUnsavedText = false;

        // The open tab survives the reload after a change
        const tabMemory = 'lesson-tab';
        $('[data-tab]').on('shown.bs.tab', (event) => sessionStorage.setItem(tabMemory, event.target.dataset.tab));
        $(() => {
            const saved = document.querySelector(`[data-tab="${sessionStorage.getItem(tabMemory)}"]`);
            if (saved) bootstrap.Tab.getOrCreateInstance(saved).show();
        });

        window.addEventListener('beforeunload', (event) => {
            if (hasUnsavedText) event.preventDefault();
        });

        async function publish(url, language) {
            if (hasUnsavedText) {
                toastr.error('Please save your changes first.');
                return;
            }

            const question = {
                title: `Publish ${language}?`,
                text: 'Visitors will see the lesson, its references and its quiz. Please publish only after you have read all of it.',
                button: `Publish ${language}`,
            };
            if (await ask(question)) saveChange(url, 'PATCH');
        }

        // ---------- Sources ----------
        function openSource(button) {
            // importNode and not cloneNode: jQuery cannot work with nodes that still belong to the template
            const source = document.importNode(document.getElementById(button.dataset.source).content, true);
            const header = source.querySelector('header');
            header.remove();

            $('#sourceHeading').text(header.dataset.label);
            $('#sourcePlace').empty().append(header.childNodes);
            $('#sourceBody').empty().append(source).scrollTop(0);
            $('#sourceRemove').attr({ 'data-url': header.dataset.remove, 'data-question': header.dataset.question });
            bootstrap.Modal.getOrCreateInstance('#sourceModal').show();
        }

        // Google Translate in the browser, the same way as on the website. Only shown, never saved.
        const translations = new Map();

        /** Pieces of at most 400 characters, cut at the end of a sentence or at least of a word. */
        function textPieces(text) {
            const pieces = [];
            while (text.length > 400) {
                let cut = text.lastIndexOf('. ', 400);
                if (cut <= 0) cut = text.lastIndexOf(' ', 400);
                if (cut <= 0) cut = 399;
                pieces.push(text.slice(0, cut + 1).trim());
                text = text.slice(cut + 1).trim();
            }
            return text ? [...pieces, text] : pieces;
        }

        async function googleTranslate(text, from, to) {
            const key = `${from}:${to}:${text}`;
            if (!translations.has(key)) {
                const pieces = await Promise.all(textPieces(text).map(async (piece) => {
                    const query = new URLSearchParams({ client: 'gtx', sl: from, tl: to, dt: 't', q: piece });
                    const response = await fetch(`https://translate.googleapis.com/translate_a/single?${query}`, { referrerPolicy: 'no-referrer' });
                    if (!response.ok) throw new Error(`HTTP ${response.status}`);
                    return (await response.json())[0].map((part) => part[0]).join('');
                }));
                translations.set(key, pieces.join(' '));
            }
            return translations.get(key);
        }

        async function translateHadith(button) {
            const body = button.closest('.modal-body');
            const target = $('[data-translated]', body);
            const source = body.querySelector('.source-part [lang=en]') || body.querySelector('.source-part .arabic');
            const lang = button.dataset.translate;

            $('[data-translate]', body).attr('aria-pressed', 'false').removeClass('active');
            $(button).attr('aria-pressed', 'true').addClass('active');
            target.html('<p class="text-muted mb-0">Translating...</p>');

            const text = await googleTranslate(source.textContent.trim(), source.lang, lang).catch(() => null);
            if (!button.classList.contains('active')) return; // another language was chosen meanwhile

            target.empty();
            if (text) {
                $('<p class="mb-1">').attr('lang', lang).text(text).appendTo(target);
                $('<small class="text-muted">').text('Translated by Google. It can contain mistakes and is not saved.').appendTo(target);
            } else {
                $(button).attr('aria-pressed', 'false').removeClass('active');
                toastr.error('Google Translate did not answer. Please try again.');
            }
        }

        // The question comes when this dialog is closed, so that there are never two on top of each other
        function removeSource(button) {
            $('#sourceModal').one('hidden.bs.modal', () => removeItem(button));
            bootstrap.Modal.getInstance('#sourceModal').hide();
        }

        // ---------- Lesson ----------
        ClassicEditor.create(document.getElementById('notes'), {
            language: { ui: 'en', content: '{{ $lang }}' },
            toolbar: ['heading', '|', 'bold', 'italic', '|', 'bulletedList', 'numberedList', 'blockQuote', '|', 'link', 'insertTable', '|', 'undo', 'redo'],
            heading: {
                options: [
                    { model: 'paragraph', title: 'Text', class: 'ck-heading_paragraph' },
                    { model: 'heading2', view: 'h2', title: 'Heading', class: 'ck-heading_heading2' },
                    { model: 'heading3', view: 'h3', title: 'Small heading', class: 'ck-heading_heading3' },
                ],
            },
        }).then((editor) => {
            notesEditor = editor;
            @unless ($canEdit)
                editor.enableReadOnlyMode('permission');
            @endunless
            editor.model.document.on('change:data', () => (hasUnsavedText = true));
        }).catch((error) => console.error(error));

        function addKeyNote(note = {}) {
            const row = $(`
                <div class="d-flex gap-2 mb-2" data-key-note>
                    <div class="flex-grow-1">
                        <input type="text" class="form-control mb-1" data-part="title" maxlength="255" lang="{{ $lang }}" dir="auto" placeholder="Key point" aria-label="Key point">
                        <textarea class="form-control" data-part="desc" rows="2" maxlength="2000" lang="{{ $lang }}" dir="auto" placeholder="Explanation" aria-label="Explanation"></textarea>
                    </div>
                    <button type="button" class="btn btn-link text-danger px-2" aria-label="Remove key point"><i class="ti ti-trash"></i></button>
                </div>`);
            row.find('[data-part=title]').val(note.title || '');
            row.find('[data-part=desc]').val(note.desc || '');
            row.find('button').on('click', () => {
                row.remove();
                hasUnsavedText = true;
            });
            row.appendTo('#keyNotes');
        }

        ({{ Js::from($content?->key_notes ?: []) }}).forEach(addKeyNote);

        $('#lessonForm').on('input', () => (hasUnsavedText = true)).on('submit', (event) => {
            event.preventDefault();

            saveChange('{{ route('cms.lessons.languages.update', [$lesson, $lang]) }}', 'PUT', {
                title: $('#title').val().trim(),
                desc: $('#desc').val().trim(),
                notes: notesEditor ? notesEditor.getData() : $('#notes').val(),
                key_notes: $('[data-key-note]').map((_, row) => ({
                    title: $('[data-part=title]', row).val(),
                    desc: $('[data-part=desc]', row).val(),
                })).get(),
                video_url: $('#video_url').val().trim() || null,
                audio_url: $('#audio_url').val().trim() || null,
            }).done(() => (hasUnsavedText = false));
        });

        // ---------- References ----------
        let referenceTarget = null;

        function openReference(reference = null) {
            referenceTarget = reference;
            document.getElementById('referenceForm').reset();
            $('#referenceHeading').text(reference ? 'Edit reference' : 'Add reference');
            $('#ref_source').val(reference?.source_url || '');
            $('[data-language]').each((_, column) => {
                const text = reference?.texts[column.dataset.language] || {};
                $('[data-part=title]', column).val(text.title || (reference && column.dataset.language === languages[0] ? reference.title : ''));
                $('[data-part=text]', column).val(text.text || '');
            });
            bootstrap.Modal.getOrCreateInstance('#referenceModal').show();
        }

        $('#referenceForm').on('submit', (event) => {
            event.preventDefault();

            const translations = {};
            $('[data-language]').each((_, column) => {
                translations[column.dataset.language] = {
                    title: $('[data-part=title]', column).val(),
                    text: $('[data-part=text]', column).val(),
                };
            });
            saveChange(referenceTarget ? referenceTarget.url : '{{ route('cms.lessons.references.store', $lesson) }}', referenceTarget ? 'PUT' : 'POST', {
                translations,
                source_url: $('#ref_source').val().trim() || null,
            });
        });

        // ---------- Search ----------
        const searchUrls = { quran: '{{ route('cms.lessons.search.quran') }}', hadith: '{{ route('cms.lessons.search.hadith') }}' };
        const searchHints = { quran: 'Such as 2:255, 2:255-257 or patience', hadith: 'Such as bukhari 8 or intention' };
        let addUrls = {};

        const searchPlace = () => $('[name=search_in]:checked').val();

        function openSearch(button) {
            addUrls = { quran: button.dataset.quran, hadith: button.dataset.hadith };
            $('#searchResults').empty();
            $('#searchText').val('').attr('placeholder', searchHints[searchPlace()]);
            bootstrap.Modal.getOrCreateInstance('#searchModal').show();
        }

        $('[name=search_in]').on('change', () => {
            $('#searchResults').empty();
            $('#searchText').attr('placeholder', searchHints[searchPlace()]);
        });

        $('#searchForm').on('submit', (event) => {
            event.preventDefault();

            const place = searchPlace();
            const text = $('#searchText').val().trim();
            const results = $('#searchResults').html('<p class="text-muted mt-3">Searching...</p>');

            $.get(searchUrls[place], { text })
                .done((found) => {
                    results.empty();
                    if (!found.length) results.html('<p class="text-muted mt-3">Nothing found.</p>');

                    // "2:255-257" can be added as one reference
                    const [first, last] = [found[0], found[found.length - 1]];
                    if (place === 'quran' && /\d\s*-\s*\d+$/.test(text) && found.length > 1) {
                        $('<button type="button" class="btn btn-primary btn-sm mt-3">')
                            .text(`Add all ${found.length} verses together`)
                            .on('click', () => saveChange(addUrls.quran, 'POST', { surah_id: first.surah_id, verse_no: first.verse_no, verse_to: last.verse_no }))
                            .appendTo(results);
                    }
                    found.forEach((item) => results.append(resultCard(item, place)));
                })
                .fail((xhr) => {
                    results.empty();
                    toastr.error(ajaxError(xhr, 'The search did not work. Please try again.'));
                });
        });

        function resultCard(item, place) {
            const card = $(`
                <div class="source-text">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <span><strong data-label></strong> <span class="badge bg-light text-muted" data-grading></span></span>
                        <button type="button" class="btn btn-sm btn-outline-primary">Add</button>
                    </div>
                    <div class="long-text"><p class="arabic" dir="rtl" lang="ar"></p><p data-text></p></div>
                </div>`);
            card.find('[data-label]').text(item.label);
            card.find('.arabic').text(item.arabic);
            card.find('[data-text]').text(item.text || '');
            card.find('[data-grading]').text(place === 'hadith' ? item.grading || 'No grading' : '');
            card.find('button').on('click', () => saveChange(addUrls[place], 'POST',
                place === 'hadith' ? { hadith_verse_id: item.hadith_verse_id } : { surah_id: item.surah_id, verse_no: item.verse_no }));
            return card;
        }

        // ---------- Quiz ----------
        let questionTarget = null;

        function openQuestion(question = null) {
            questionTarget = question;
            document.getElementById('questionForm').reset();
            $('#questionHeading').text(question ? 'Edit question' : 'Add question');
            if (question) $(`[name=correct][value=${question.correct}]`).prop('checked', true);
            languages.forEach((lang) => {
                const text = question?.texts[lang] || {};
                $(`#question_${lang}`).val(text.question || '');
                $(`#explanation_${lang}`).val(text.explanation || '');
                $(`[data-option=${lang}]`).each((i, input) => (input.value = (text.options || [])[i] || ''));
            });
            bootstrap.Modal.getOrCreateInstance('#questionModal').show();
        }

        $('#questionForm').on('submit', (event) => {
            event.preventDefault();

            const options = (lang) => $(`[data-option=${lang}]`).map((_, input) => input.value.trim()).get();
            // A row that is empty in every language is no answer
            const rows = [0, 1, 2, 3].filter((i) => languages.some((lang) => options(lang)[i]));
            const correct = rows.indexOf(Number($('[name=correct]:checked').val() ?? -1));

            const translations = {};
            languages.forEach((lang) => {
                translations[lang] = {
                    question: $(`#question_${lang}`).val().trim(),
                    options: rows.map((i) => options(lang)[i]),
                    explanation: $(`#explanation_${lang}`).val().trim(),
                };
            });
            saveChange(questionTarget ? questionTarget.url : '{{ route('cms.lessons.questions.store', $lesson) }}', questionTarget ? 'PUT' : 'POST', {
                correct_option: correct < 0 ? null : correct,
                translations,
            });
        });
    </script>
@endpush
