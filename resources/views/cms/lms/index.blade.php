@extends('layouts.cms')

@php
    use App\Enums\LmsLessonState;

    $languages = config('app.lesson_languages');
    $lessons = $courses->flatMap->lessons;
    $online = fn($lessons, $lang) => $lessons->filter(fn($lesson) => $lesson->state($lang) === LmsLessonState::ONLINE)->count();
    $toReview = $lessons->filter(fn($lesson) => collect($languages)->contains(fn($lang) => $lesson->state($lang) === LmsLessonState::REVIEW))->count();
    $stats = [
        ['Courses', $courses->count()],
        ['Lessons', $lessons->count(), ['url' => route('cms.lessons.index')]],
        ['Lessons to review', $toReview, ['url' => route('cms.lessons.index')]],
        ['Visible to visitors', $courses->where('status', true)->count(), ['filter' => ['visible', 'yes'], 'visible' => true]],
    ];
@endphp

@section('content')
    <div class="list-page">
        <x-cms.list-head title="Courses" :stats="$stats">
            <x-slot:actions>
                @can('store lessons')
                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#importModal">Import lessons</button>
                @endcan
                @can('store courses')
                    <button type="button" class="btn btn-primary"
                        onclick="openTitles({ heading: 'Add course', url: '{{ route('cms.courses.store') }}' })">Add course</button>
                @endcan
            </x-slot:actions>
        </x-cms.list-head>

        <x-cms.list :is-empty="$courses->isEmpty()">
            @if ($courses->isNotEmpty())
                <x-slot:filters>
                    <input type="search" class="form-control" data-filter="search" placeholder="Search course" aria-label="Search course">
                    <select class="form-select" data-filter="type" data-label="Level">
                        <option value="">All</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </select>
                    <select class="form-select" data-filter="visible" data-label="Status">
                        <option value="">All</option>
                        <option value="yes">Visible</option>
                        <option value="no">Hidden</option>
                    </select>
                </x-slot:filters>
            @endif

            <x-slot:head>
                <th>Course</th>
                <th class="num">Chapters</th>
                <th class="num">Lessons</th>
                @foreach ($languages as $lang)
                    <th class="num">{{ config("app.languages.{$lang}") }} online</th>
                @endforeach
                <th class="switch">Visible</th>
                <th><span class="visually-hidden">More</span></th>
            </x-slot:head>

            <x-slot:empty>
                <h5 class="fw-bold">No courses yet</h5>
                <p class="mb-0">A course has chapters, and a chapter has lessons.</p>
            </x-slot:empty>

            @foreach ($courses as $course)
                @php
                    $title = $course->displayTitle();
                    $total = $course->lessons->count();
                @endphp
                <tr data-row data-search="{{ Str::lower($course->allTranslations->pluck('title')->push($course->slug)->implode(' ')) }}"
                    data-type="{{ $course->type->value }}" data-visible="{{ $course->status ? 'yes' : 'no' }}">
                    <td class="main">
                        <a class="row-title" href="{{ route('cms.courses.show', $course) }}">{{ $title }}</a>
                        <div class="row-meta">
                            {{ $course->type->label() }}{{ $course->coming_soon ? ', coming soon' : '' }}
                            <span class="d-block d-md-none">
                                {{ $total }} lessons{{ collect($languages)->map(fn($lang) => ', ' . $online($course->lessons, $lang) . ' online in ' . config("app.languages.{$lang}"))->implode('') }}
                            </span>
                        </div>
                    </td>
                    <td class="num">{{ $course->chapters_count ?: '–' }}</td>
                    <td class="num">{{ $total ?: '–' }}</td>
                    @foreach ($languages as $lang)
                        <td class="num">{{ $total ? $online($course->lessons, $lang) . " of {$total}" : '–' }}</td>
                    @endforeach
                    <td class="switch">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" aria-label="Visible: {{ $title }}" @checked($course->status)
                                @cannot('active courses') disabled @endcannot
                                onchange="toggleRow(this, '{{ route('cms.courses.status', $course) }}', csrfToken)">
                        </div>
                    </td>
                    <td class="menu">
                        <x-cms.row-menu :label="$title">
                            <li><a class="dropdown-item" href="{{ route('cms.courses.show', $course) }}">Chapters and lessons</a></li>
                            <li><a class="dropdown-item" href="{{ route('cms.course-translations.index', $course) }}">Description</a></li>
                            @can('update courses')
                                <li><button type="button" class="dropdown-item"
                                        onclick="openTitles({{ Js::from([
                                            'heading' => 'Edit course',
                                            'url' => route('cms.courses.update', $course),
                                            'method' => 'PUT',
                                            'titles' => $course->allTranslations->pluck('title', 'lang'),
                                            'slug' => $course->slug,
                                            'fields' => ['type' => $course->type->value, 'coming_soon' => $course->coming_soon],
                                        ]) }})">Edit</button></li>
                            @endcan
                        </x-cms.row-menu>
                    </td>
                </tr>
            @endforeach
        </x-cms.list>
    </div>

    @can('store lessons')
        <div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importHeading" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-0 pb-0 pt-4 px-4">
                        <h4 class="modal-title fw-bold text-dark" id="importHeading">Import lessons</h4>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="form-check pb-3">
                            <input class="form-check-input" type="checkbox" id="importReplace" name="replace" value="1" data-choice-extra>
                            <label class="form-check-label" for="importReplace">
                                <span class="fw-semibold text-dark">Replace published texts</span>
                                <span class="d-block text-muted small">Lessons whose file changed and that nobody on staff edited are replaced, and go back to review (offline).</span>
                            </label>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-3 py-3 border-top">
                            <span class="text-muted small">All courses, one after the other</span>
                            <button type="button" class="btn btn-sm btn-outline-primary text-nowrap" data-after="{{ route('cms.import-logs.index') }}"
                                onclick="importAll(this)">Import all</button>
                        </div>
                        @foreach ($files as $file)
                            @php $last = $lastImports[$file['title']] ?? null; @endphp
                            <div class="d-flex align-items-center justify-content-between gap-3 py-2 border-top">
                                <span>
                                    <strong class="d-block text-dark">{{ $file['title'] }}</strong>
                                    <span class="d-block text-muted small">{{ $file['written'] }} of {{ $file['total'] }} lessons written</span>
                                    <span class="d-block text-muted small">
                                        {{ $last ? 'Last imported ' . \Illuminate\Support\Carbon::parse($last)->format('d M Y, H:i') . ' UTC' : 'Never imported' }}
                                    </span>
                                </span>
                                <button type="button" class="btn btn-sm btn-primary text-nowrap" data-import="{{ route('cms.courses.import') }}"
                                    data-choice="{{ json_encode(['course' => $file['slug']]) }}" data-after="{{ route('cms.import-logs.index') }}"
                                    onclick="runImport(this)">Import</button>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endcan

    @canany(['store courses', 'update courses'])
        <x-cms.lms-titles-modal :languages="array_unique([...$languages, 'ar'])">
            <div class="mb-3">
                <label class="form-label fw-semibold" for="course_type">Level</label>
                <select class="form-select" id="course_type" name="type">
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-check mb-3">
                <input type="checkbox" class="form-check-input" id="coming_soon" name="coming_soon">
                <label class="form-check-label" for="coming_soon">Show as "coming soon"</label>
            </div>
        </x-cms.lms-titles-modal>
    @endcanany
@endsection

@push('scripts')
    <script>
        const csrfToken = '{{ csrf_token() }}';
    </script>
@endpush
