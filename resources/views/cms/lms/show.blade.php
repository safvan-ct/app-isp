@extends('layouts.cms')

@php
    use App\Enums\LmsLessonState;

    $languages = config('app.lesson_languages');
    $title = $course->displayTitle();
    $lessons = $course->chapters->flatMap->lessons;
    $count = fn($lang, $state) => $lessons->filter(fn($lesson) => $lesson->state($lang) === $state)->count();
    $stats = [
        ['Chapters', $course->chapters->count()],
        ['Lessons', $lessons->count()],
        ...array_map(fn($lang) => ['Online in ' . config("app.languages.{$lang}"), $count($lang, LmsLessonState::ONLINE)], $languages),
    ];
@endphp

@push('styles')
    <style>
        .outline-chapter {
            background: #fff;
            border: 1px solid var(--desert-dune);
            border-radius: 10px;
            margin-bottom: 1.25rem;
        }

        .outline-head,
        .outline-lesson {
            display: grid;
            align-items: center;
            column-gap: 1rem;
            padding: 0.6rem 1rem 0.6rem 1.25rem;
        }

        .outline-head {
            grid-template-columns: minmax(0, 1fr) auto auto;
            background: var(--desert-sand-soft);
            border-radius: 9px 9px 0 0;
        }

        .outline-head h2 {
            margin: 0;
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--desert-night);
            overflow-wrap: anywhere;
        }

        .outline-head .lesson-facts {
            margin-left: 0.5rem;
            font-weight: 400;
        }

        /* Fixed columns, so that languages and numbers stand below each other */
        .outline-lesson {
            grid-template-columns: minmax(0, 1fr) repeat(var(--languages), 12.75rem) 12.5rem 2.75rem;
            border-top: 1px solid var(--desert-line);
        }

        .outline-lesson:hover {
            background: var(--desert-sand-soft);
        }

        .outline-chapter .outline-lesson:last-child {
            border-radius: 0 0 9px 9px;
        }

        .outline-lesson .lesson-title {
            color: var(--desert-night);
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .outline-lesson a.lesson-title:hover {
            color: var(--desert-terracotta-dark);
            text-decoration: underline;
        }

        .outline-lesson .dropdown {
            justify-self: end;
        }

        .lesson-facts {
            color: var(--desert-muted);
            font-size: 0.85rem;
        }

        .is-hidden .lesson-title,
        .is-hidden>.outline-head h2 {
            color: var(--desert-muted);
        }

        @media (max-width: 1199.98px) {
            .outline-lesson {
                display: flex;
                flex-wrap: wrap;
                gap: 0.4rem 0.5rem;
                position: relative;
                padding-right: 3.5rem;
            }

            .outline-lesson .lesson-title,
            .outline-lesson .lesson-facts {
                flex: 0 0 100%;
            }

            .outline-lesson .lesson-facts:empty {
                display: none;
            }

            .outline-lesson .dropdown {
                position: absolute;
                top: 0.35rem;
                right: 1rem;
            }
        }
    </style>
@endpush

@section('content')
    <div class="list-page" style="--languages: {{ count($languages) }}">
        <x-cms.list-head :title="$title" :stats="$stats" :path="['Courses' => route('cms.courses.index')]">
            <x-slot:actions>
                @can('active courses')
                    <button type="button" class="btn btn-outline-primary"
                        onclick="saveChange('{{ route('cms.courses.status', $course) }}', 'PATCH')">{{ $course->status ? 'Hide from visitors' : 'Show to visitors' }}</button>
                @else
                    <span class="text-muted align-self-center">{{ $course->status ? 'Visible to visitors' : 'Hidden from visitors' }}</span>
                @endcan
                <a class="btn btn-outline-primary" href="{{ route('cms.course-translations.index', $course) }}">Course description</a>
                @can('store chapters')
                    <button type="button" class="btn btn-primary"
                        onclick="openTitles({{ Js::from(['heading' => 'Add chapter', 'url' => route('cms.chapters.store'), 'fields' => ['course_id' => $course->id]]) }})">Add chapter</button>
                @endcan
            </x-slot:actions>
        </x-cms.list-head>

        <div data-sort-list data-sort-url="{{ route('cms.chapters.sort') }}">
            @forelse ($course->chapters as $chapter)
                @php $chapterTitle = $chapter->displayTitle(); @endphp
                <section class="outline-chapter {{ $chapter->status ? '' : 'is-hidden' }}" data-sort-id="{{ $chapter->id }}">
                    <div class="outline-head">
                        <h2>
                            {{ $loop->iteration }}. {{ $chapterTitle }}
                            <span class="lesson-facts">{{ $chapter->lessons->count() }} {{ Str::plural('lesson', $chapter->lessons->count()) }}{{ $chapter->status ? '' : ', hidden from visitors' }}</span>
                        </h2>
                        @can('store lessons')
                            <button type="button" class="btn btn-sm btn-outline-primary"
                                onclick="openTitles({{ Js::from(['heading' => "Add lesson to {$chapterTitle}", 'url' => route('cms.lessons.store'), 'fields' => ['chapter_id' => $chapter->id]]) }})">Add lesson</button>
                        @else
                            <span></span>
                        @endcan
                        <x-cms.row-menu :label="$chapterTitle">
                            @can('update chapters')
                                <li><button type="button" class="dropdown-item"
                                        onclick="openTitles({{ Js::from(['heading' => 'Edit chapter', 'url' => route('cms.chapters.update', $chapter), 'method' => 'PUT', 'titles' => $chapter->allTranslations->pluck('title', 'lang'), 'slug' => $chapter->slug]) }})">Edit titles</button></li>
                            @endcan
                            @can('sort chapters')
                                <li><button type="button" class="dropdown-item" onclick="moveItem(this, -1)" @disabled($loop->first)>Move up</button></li>
                                <li><button type="button" class="dropdown-item" onclick="moveItem(this, 1)" @disabled($loop->last)>Move down</button></li>
                            @endcan
                            @can('active chapters')
                                <li><button type="button" class="dropdown-item"
                                        onclick="saveChange('{{ route('cms.chapters.status', $chapter) }}', 'PATCH')">{{ $chapter->status ? 'Hide from visitors' : 'Show to visitors' }}</button></li>
                            @endcan
                            @can('delete chapters')
                                <li><button type="button" class="dropdown-item text-danger" data-url="{{ route('cms.chapters.destroy', $chapter) }}"
                                        data-question="Delete the chapter &quot;{{ $chapterTitle }}&quot; with {{ $chapter->lessons->count() }} lessons?"
                                        onclick="removeItem(this)">Delete</button></li>
                            @endcan
                        </x-cms.row-menu>
                    </div>

                    <div data-sort-list data-sort-url="{{ route('cms.lessons.sort') }}">
                        @forelse ($chapter->lessons as $lesson)
                            @php $lessonTitle = $lesson->displayTitle(); @endphp
                            <div class="outline-lesson {{ $lesson->status ? '' : 'is-hidden' }}" data-sort-id="{{ $lesson->id }}">
                                <a class="lesson-title" href="{{ route('cms.lessons.manage', $lesson) }}">{{ $loop->parent->iteration }}.{{ $loop->iteration }} {{ $lessonTitle }}{{ $lesson->status ? '' : ' (hidden)' }}</a>
                                @foreach ($languages as $lang)
                                    <span><x-cms.lms-lesson-state :lesson="$lesson" :lang="$lang" /></span>
                                @endforeach
                                <span class="lesson-facts">{{ $lesson->all_references_count || $lesson->questions_count ? "{$lesson->all_references_count} references, {$lesson->questions_count} questions" : '' }}</span>
                                <x-cms.row-menu :label="$lessonTitle">
                                    <li><a class="dropdown-item" href="{{ route('cms.lessons.manage', $lesson) }}">Open</a></li>
                                    @can('update lessons')
                                        <li><button type="button" class="dropdown-item"
                                                onclick="openTitles({{ Js::from(['heading' => 'Edit lesson titles', 'url' => route('cms.lessons.update', $lesson), 'method' => 'PUT', 'titles' => $lesson->allTranslations->pluck('title', 'lang'), 'slug' => $lesson->slug]) }})">Edit titles</button></li>
                                    @endcan
                                    @can('sort lessons')
                                        <li><button type="button" class="dropdown-item" onclick="moveItem(this, -1)" @disabled($loop->first)>Move up</button></li>
                                        <li><button type="button" class="dropdown-item" onclick="moveItem(this, 1)" @disabled($loop->last)>Move down</button></li>
                                    @endcan
                                    @can('active lessons')
                                        <li><button type="button" class="dropdown-item"
                                                onclick="saveChange('{{ route('cms.lessons.status', $lesson) }}', 'PATCH')">{{ $lesson->status ? 'Hide from visitors' : 'Show to visitors' }}</button></li>
                                    @endcan
                                    @can('delete lessons')
                                        <li><button type="button" class="dropdown-item text-danger" data-url="{{ route('cms.lessons.destroy', $lesson) }}"
                                                data-question="Delete the lesson &quot;{{ $lessonTitle }}&quot; with its notes, references and quiz?"
                                                onclick="removeItem(this)">Delete</button></li>
                                    @endcan
                                </x-cms.row-menu>
                            </div>
                        @empty
                            <div class="outline-lesson text-muted">No lessons yet.</div>
                        @endforelse
                    </div>
                </section>
            @empty
                <div class="outline-chapter text-center text-muted p-5">No chapters yet.</div>
            @endforelse
        </div>
    </div>

    @canany(['store chapters', 'update chapters', 'store lessons', 'update lessons'])
        <x-cms.lms-titles-modal :languages="$languages" />
    @endcanany
@endsection
