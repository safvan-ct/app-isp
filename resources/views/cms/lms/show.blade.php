@extends('layouts.cms')

@php
    $languages = config('app.lesson_languages');
    $title = $course->displayTitle();
@endphp

@push('styles')
    <style>
        .outline {
            max-width: 1100px;
            margin: 0 auto;
        }

        .outline-chapter {
            background: #fff;
            border: 1px solid var(--desert-dune);
            border-radius: 10px;
            margin-bottom: 1rem;
        }

        .outline-head,
        .outline-lesson {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem 1rem;
            padding: 0.75rem 1rem 0.75rem 1.25rem;
        }

        .outline-head h2 {
            flex: 1 1 260px;
            margin: 0;
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--desert-night);
        }

        .outline-lesson {
            border-top: 1px solid var(--desert-line);
        }

        .outline-lesson:hover {
            background: var(--desert-sand-soft);
        }

        .outline-lesson .lesson-title {
            flex: 1 1 260px;
            color: var(--desert-night);
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .outline-lesson .lesson-facts {
            color: var(--desert-muted);
            font-size: 0.85rem;
        }

        .is-hidden .lesson-title,
        .is-hidden>.outline-head h2 {
            color: var(--desert-muted);
        }
    </style>
@endpush

@section('content')
    <div class="outline">
        <x-cms.page-header :title="$title" :breadcrumb="[['label' => 'Courses', 'link' => route('cms.courses.index')], ['label' => $title]]" />

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <span class="text-muted">{{ $course->status ? 'Visible to visitors' : 'Hidden from visitors' }}</span>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-primary" href="{{ route('cms.course-translations.index', $course) }}">Course description</a>
                @can('store chapters')
                    <button type="button" class="btn btn-primary"
                        onclick="openTitles({{ Js::from(['heading' => 'Add chapter', 'url' => route('cms.chapters.store'), 'fields' => ['course_id' => $course->id]]) }})">Add chapter</button>
                @endcan
            </div>
        </div>

        <div data-sort-list data-sort-url="{{ route('cms.chapters.sort') }}">
            @forelse ($course->chapters as $chapter)
                @php $chapterTitle = $chapter->displayTitle(); @endphp
                <section class="outline-chapter {{ $chapter->status ? '' : 'is-hidden' }}" data-sort-id="{{ $chapter->id }}">
                    <div class="outline-head">
                        <h2>{{ $loop->iteration }}. {{ $chapterTitle }}</h2>
                        @unless ($chapter->status)
                            <span class="badge bg-light text-muted">Hidden</span>
                        @endunless
                        @can('store lessons')
                            <button type="button" class="btn btn-sm btn-outline-primary"
                                onclick="openTitles({{ Js::from(['heading' => "Add lesson to {$chapterTitle}", 'url' => route('cms.lessons.store'), 'fields' => ['chapter_id' => $chapter->id]]) }})">Add lesson</button>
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
                                <a class="lesson-title" href="{{ route('cms.lessons.manage', $lesson) }}">{{ $loop->parent->iteration }}.{{ $loop->iteration }} {{ $lessonTitle }}</a>
                                @unless ($lesson->status)
                                    <span class="badge bg-light text-muted">Hidden</span>
                                @endunless
                                <span class="d-flex flex-wrap gap-1">
                                    @foreach ($languages as $lang)
                                        <x-cms.lms-lesson-state :lesson="$lesson" :lang="$lang" />
                                    @endforeach
                                </span>
                                <span class="lesson-facts">{{ $lesson->all_references_count }} references, {{ $lesson->questions_count }} questions</span>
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
