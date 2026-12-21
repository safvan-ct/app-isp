@extends('layouts.cms')

@php
    use App\Enums\LmsLessonState;

    $count = fn($lang, $state) => $lessons->filter(fn($lesson) => $lesson->state($lang) === $state)->count();
    $stats = [['Lessons', $lessons->count(), ['count' => '']]];
    foreach (array_slice($languages, 0, 2) as $lang) {
        $stats[] = ['To review in ' . config("app.languages.{$lang}"), $count($lang, LmsLessonState::REVIEW), ['filter' => [$lang, 'review'], 'count' => "{$lang}=review"]];
    }
    $stats[] = ['Online', $lessons->filter->isOnline()->count(), ['count' => 'online=1']];
    $courses = $lessons->map(fn($lesson) => $lesson->chapter->course)->unique('id');
    $chapters = $lessons->map(fn($lesson) => $lesson->chapter)->unique('id')->groupBy('course_id');
@endphp

@section('content')
    <div class="list-page">
        <x-cms.list-head title="Lessons" :stats="$stats" />

        <x-cms.list :is-empty="$lessons->isEmpty()">
            @if ($lessons->isNotEmpty())
                <x-slot:filters>
                    <input type="search" class="form-control" data-filter="search" placeholder="Search lesson or chapter" aria-label="Search lesson or chapter">
                    <select class="form-select" data-filter="course" data-label="Course" data-scope>
                        <option value="">All</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}">{{ $course->displayTitle() }}</option>
                        @endforeach
                    </select>
                    <select class="form-select" data-filter="chapter" data-label="Chapter" data-follows="course">
                        <option value="">All</option>
                        @foreach ($courses as $course)
                            <optgroup label="{{ $course->displayTitle() }}">
                                @foreach ($chapters[$course->id] as $chapter)
                                    <option value="{{ $chapter->id }}" data-course="{{ $course->id }}">{{ $chapter->displayTitle() }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @foreach ($languages as $lang)
                        <select class="form-select" data-filter="{{ $lang }}" data-label="{{ config("app.languages.{$lang}") }}">
                            <option value="">All</option>
                            @foreach (LmsLessonState::cases() as $state)
                                <option value="{{ $state->value }}">{{ $state->label() }}</option>
                            @endforeach
                        </select>
                    @endforeach
                </x-slot:filters>
            @endif

            <x-slot:head>
                <th>Lesson</th>
                <th class="num">References</th>
                <th class="num">Questions</th>
                <th>Languages</th>
            </x-slot:head>

            <x-slot:empty>
                <h5 class="fw-bold">No lessons yet</h5>
                <p>Open a course to add chapters and lessons.</p>
                <a class="btn btn-primary" href="{{ route('cms.courses.index') }}">Courses</a>
            </x-slot:empty>

            @foreach ($lessons as $lesson)
                @php $chapter = $lesson->chapter; @endphp
                <tr data-row data-search="{{ Str::lower($lesson->allTranslations->concat($chapter->allTranslations)->pluck('title')->push($lesson->slug)->implode(' ')) }}"
                    data-course="{{ $chapter->course_id }}" data-chapter="{{ $chapter->id }}" data-online="{{ $lesson->isOnline() ? 1 : 0 }}" @foreach ($languages as $lang) data-{{ $lang }}="{{ $lesson->state($lang)->value }}" @endforeach>
                    <td class="main">
                        <a class="row-title" href="{{ route('cms.lessons.manage', $lesson) }}">{{ $lesson->displayTitle() }}</a>
                        <div class="row-meta">{{ $chapter->course->displayTitle() }}, {{ $chapter->displayTitle() }}{{ $lesson->status ? '' : ', hidden' }}</div>
                    </td>
                    <td class="num">{{ $lesson->all_references_count ?: '–' }}</td>
                    <td class="num">{{ $lesson->questions_count ?: '–' }}</td>
                    <td class="step" style="width: auto">
                        @foreach ($languages as $lang)
                            <x-cms.lms-lesson-state :lesson="$lesson" :lang="$lang" />
                        @endforeach
                    </td>
                </tr>
            @endforeach
        </x-cms.list>
    </div>
@endsection
