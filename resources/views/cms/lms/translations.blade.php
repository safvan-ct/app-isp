@extends('layouts.cms')

@php
    $languages = config('app.languages');
    // The languages of the lessons first
    $codes = array_unique([...config('app.lesson_languages'), ...array_keys($languages)]);
    $written = $course->allTranslations->keyBy('lang');
    $coursePage = route('cms.courses.show', $course);
@endphp

@push('styles')
    <style>
        .cms-list .description-text {
            max-width: 60ch;
            margin-top: 0.15rem;
        }

        .cms-list .description-edit {
            width: 110px;
            text-align: right;
        }

        .key-point {
            display: grid;
            grid-template-columns: minmax(0, 2fr) minmax(0, 3fr) auto;
            gap: 0.5rem;
            align-items: start;
            margin-bottom: 0.5rem;
        }

        #descriptionModal .ck-editor__editable_inline {
            min-height: 150px;
        }

        .ck.ck-balloon-panel,
        .ck.ck-dropdown__panel {
            z-index: 1060 !important;
        }

        @media (max-width: 767.98px) {
            .cms-list tbody td.description-edit {
                display: block;
                grid-column: 3;
                grid-row: 1;
            }

            .key-point {
                grid-template-columns: minmax(0, 1fr) auto;
            }

            .key-point textarea {
                grid-column: 1 / 3;
                grid-row: 2;
            }
        }
    </style>
@endpush

@section('content')
    <div class="list-page">
        <div class="mb-3">
            <x-cms.list-head title="Course description" :path="['Courses' => route('cms.courses.index'), $course->displayTitle() => $coursePage]" />
        </div>

        <x-cms.list :pager="false">
            <x-slot:head>
                <th style="width: 130px">Language</th>
                <th>Title and description</th>
                <th>Duration</th>
                <th>Instructor</th>
                <th class="switch">Visible</th>
                <th><span class="visually-hidden">Edit</span></th>
            </x-slot:head>

            @foreach ($codes as $code)
                @php
                    $text = $written->get($code);
                    $language = $languages[$code];
                @endphp
                <tr>
                    <td class="fw-semibold">{{ $language }}</td>
                    <td class="main">
                        <div class="row-meta d-md-none">{{ $language }}</div>
                        @if ($text)
                            <div class="row-title" lang="{{ $text->lang }}" dir="auto">{{ $text->title }}</div>
                            <div class="row-meta description-text" lang="{{ $text->lang }}" dir="auto">{{ $text->desc ? Str::limit(strip_tags($text->desc), 140) : 'No description' }}</div>
                        @else
                            <span class="text-muted">Not written</span>
                        @endif
                    </td>
                    <td class="text-nowrap">{{ $text?->duration ? $text->duration . ' ' . Str::plural('week', (int) $text->duration) : '–' }}</td>
                    <td>{{ $text?->author?->name ?? '–' }}</td>
                    <td class="switch">
                        @if ($text)
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" aria-label="Visible: {{ $language }}" @checked($text->status)
                                    @cannot('active courses') disabled @endcannot
                                    onchange="toggleRow(this, '{{ route('cms.course-translations.status', $text) }}', csrfToken)">
                            </div>
                        @endif
                    </td>
                    <td class="description-edit">
                        @if ($text && Auth::user()->can('update courses'))
                            <button type="button" class="btn btn-sm btn-outline-primary" aria-label="Edit {{ $language }}"
                                onclick="openDescription({{ Js::from([
                                    'heading' => "Edit {$language}",
                                    'url' => route('cms.course-translations.update', $text),
                                    'method' => 'PUT',
                                    'text' => $text->only(['lang', 'title', 'desc', 'objectives', 'key_points', 'duration', 'author_id']),
                                ]) }})">Edit</button>
                        @elseif (!$text && Auth::user()->can('store courses'))
                            <button type="button" class="btn btn-sm btn-primary" aria-label="Add {{ $language }}"
                                onclick="openDescription({{ Js::from([
                                    'heading' => "Add {$language}",
                                    'url' => route('cms.course-translations.store'),
                                    'method' => 'POST',
                                    // Both are the same in every language as a rule
                                    'text' => ['lang' => $code, 'duration' => $written->first()?->duration, 'author_id' => $written->first()?->author_id],
                                ]) }})">Add</button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-cms.list>
    </div>

    @canany(['store courses', 'update courses'])
        <div class="modal fade" id="descriptionModal" tabindex="-1" aria-labelledby="descriptionHeading" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <form id="descriptionForm" class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-0 pb-0 pt-4 px-4">
                        <h4 class="modal-title fw-bold text-dark" id="descriptionHeading"></h4>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="title">Title</label>
                            <input type="text" class="form-control" id="title" maxlength="191" dir="auto" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold" for="author_id">Instructor</label>
                                <select class="form-select" id="author_id">
                                    <option value="">None</option>
                                    @foreach ($instructors as $instructor)
                                        <option value="{{ $instructor->id }}">{{ $instructor->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold" for="duration">Duration in weeks</label>
                                <input type="number" class="form-control" id="duration" min="0">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="desc">Description</label>
                            <textarea class="form-control" id="desc" rows="3" dir="auto"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="objectives">What students learn</label>
                            <textarea class="form-control" id="objectives"></textarea>
                        </div>

                        <div class="form-label fw-semibold">Key points</div>
                        <div id="keyPoints"></div>
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="addKeyPoint()">Add key point</button>

                        <template id="keyPointRow">
                            <div class="key-point">
                                <input type="text" class="form-control" placeholder="Topic" aria-label="Topic" dir="auto">
                                <textarea class="form-control" rows="1" placeholder="Description" aria-label="Description" dir="auto"></textarea>
                                <button type="button" class="btn btn-link text-danger px-2" aria-label="Remove key point" onclick="this.parentElement.remove()">
                                    <i class="ti ti-trash"></i>
                                </button>
                            </div>
                        </template>
                    </div>

                    <div class="modal-footer border-0 pt-0 pb-4 px-4">
                        <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary rounded-3 px-4">Save</button>
                    </div>
                </form>
            </div>
        </div>
    @endcanany
@endsection

@canany(['store courses', 'update courses'])
    @push('scripts')
        <script src="https://cdn.ckeditor.com/ckeditor5/40.0.0/classic/ckeditor.js"></script>
        <script>
            let descriptionTarget = {};
            let objectivesEditor = null;

            // Without the editor (its server cannot be reached) the plain text field still works.
            if (window.ClassicEditor) {
                ClassicEditor
                    .create(document.getElementById('objectives'), {
                        toolbar: ['heading', '|', 'bold', 'italic', 'link', '|', 'bulletedList', 'numberedList', 'blockQuote', '|', 'undo', 'redo']
                    })
                    .then((editor) => (objectivesEditor = editor))
                    .catch(console.error);
            }

            function addKeyPoint(point = {}) {
                const row = document.getElementById('keyPointRow').content.firstElementChild.cloneNode(true);
                row.querySelector('input').value = point.topic || '';
                row.querySelector('textarea').value = point.desc || point.description || '';
                document.getElementById('keyPoints').append(row);
            }

            function openDescription({ heading, url, method, text }) {
                descriptionTarget = { url, method, lang: text.lang };

                $('#descriptionHeading').text(heading);
                ['title', 'desc', 'duration', 'author_id'].forEach((field) => $(`#${field}`).val(text[field] ?? ''));
                objectivesEditor ? objectivesEditor.setData(text.objectives || '') : $('#objectives').val(text.objectives || '');

                $('#keyPoints').empty();
                (text.key_points || []).forEach(addKeyPoint);

                bootstrap.Modal.getOrCreateInstance('#descriptionModal').show();
            }

            $('#descriptionForm').on('submit', function(event) {
                event.preventDefault();

                const points = $('.key-point', this).get()
                    .map((row) => ({ topic: row.querySelector('input').value.trim(), desc: row.querySelector('textarea').value.trim() }))
                    .filter((point) => point.topic || point.desc);

                saveChange(descriptionTarget.url, descriptionTarget.method, {
                    course_id: @json($course->id),
                    lang: descriptionTarget.lang,
                    title: $('#title').val().trim(),
                    author_id: $('#author_id').val() || null,
                    duration: $('#duration').val() || null,
                    desc: $('#desc').val(),
                    objectives: objectivesEditor ? objectivesEditor.getData() : $('#objectives').val(),
                    key_points: points,
                });
            });
        </script>
    @endpush
@endcanany
