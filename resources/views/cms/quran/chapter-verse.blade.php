@extends('layouts.cms')

@php
    $selectedChapter = $chapters->firstWhere('id', $filters['chapter_id']);
    $titleOf = fn($chapter) => "{$chapter->id}. " . ($chapter->translations->firstWhere('lang', 'en')?->name ?? $chapter->name);
    $isComplete = fn($chapter) => $chapter->verses_count >= $chapter->no_of_verses;
    $language = $languages[$filters['lang']];
    // A language is always chosen, so it does not count as a filter.
    $isFiltered = $filters['search'] || $filters['status'];
    $cards = [
        ['Verses', $stats['total']],
        ['Chapters with missing verses', $chapters->reject($isComplete)->count()],
        ["Without a {$language} text", $stats['untranslated']],
        ['Visible to visitors', $stats['active'], ['url' => route('cms.quran-verses.index', array_filter(['status' => 'active', 'per_page' => $verses->perPage()] + $filters)), 'visible' => true]],
    ];
    $importsPage = auth()->user()->can('view import-logs') ? route('cms.import-logs.index') : route('cms.quran-verses.index');
@endphp

@section('content')
    <div class="list-page">
        <x-cms.list-head title="Quran Verses" :stats="$cards">
            <x-slot:actions>
                @can('update quran-verse')
                    <button data-bs-toggle="modal" data-bs-target="#importModal" class="btn btn-primary">Import verses</button>
                @endcan
            </x-slot:actions>
        </x-cms.list-head>

        <x-cms.list :is-empty="$verses->isEmpty()" :pages="$verses" form="verseFilters">
            @if ($chapters->isNotEmpty())
                <x-slot:filters>
                    <form method="GET" action="{{ route('cms.quran-verses.index') }}" class="list-filters" id="verseFilters">
                        <select class="form-select" name="chapter_id" aria-label="Chapter" style="max-width: 240px" onchange="this.form.submit()">
                            <option value="">All chapters</option>
                            @foreach ($chapters as $chapter)
                                <option value="{{ $chapter->id }}" @selected($selectedChapter?->id === $chapter->id)>{{ $titleOf($chapter) }}</option>
                            @endforeach
                        </select>
                        <select class="form-select" name="lang" aria-label="Translation" onchange="this.form.submit()">
                            @foreach ($languages as $key => $name)
                                <option value="{{ $key }}" @selected($filters['lang'] === $key)>{{ $name }}</option>
                            @endforeach
                        </select>
                        <select class="form-select" name="status" aria-label="Visibility" onchange="this.form.submit()">
                            <option value="">Visible and hidden</option>
                            <option value="active" @selected($filters['status'] === 'active')>Only visible</option>
                            <option value="inactive" @selected($filters['status'] === 'inactive')>Only hidden</option>
                        </select>
                        <input type="search" class="form-control" name="search" value="{{ $filters['search'] }}"
                            placeholder="Search number or text" aria-label="Search number or text">
                        <button class="btn btn-outline-primary">Search</button>
                        @if ($isFiltered || $selectedChapter)
                            <a class="px-2" href="{{ route('cms.quran-verses.index', ['lang' => $filters['lang'], 'per_page' => $verses->perPage()]) }}">Clear filters</a>
                        @endif
                    </form>
                </x-slot:filters>
            @endif

            <x-slot:head>
                <th>No.</th>
                <th>Verse</th>
                <th class="switch">Visible</th>
                <th><span class="visually-hidden">More</span></th>
            </x-slot:head>

            <x-slot:empty>
                @if ($isFiltered)
                    <p class="mb-0">No verse matches these filters.</p>
                @elseif ($chapters->isEmpty())
                    <h5 class="fw-bold">There are no chapters yet</h5>
                    <p>Verses belong to a chapter, so import those first.</p>
                    <a href="{{ route('cms.quran-chapters.index') }}" class="btn btn-primary">Go to chapters</a>
                @else
                    <h5 class="fw-bold">{{ $selectedChapter ? $titleOf($selectedChapter) . ' has no verses yet' : 'No verses yet' }}</h5>
                    <p class="mb-0">Use <strong>Import verses</strong> to load them.</p>
                @endif
            </x-slot:empty>

            @foreach ($verses as $verse)
                @php
                    $translation = $verse->allTranslations->first();
                    $number = "{$verse->quran_chapter_id}:{$verse->number_in_chapter}";
                @endphp
                <tr>
                    <td class="text-nowrap">{{ $number }}</td>
                    <td class="main">
                        <div class="row-arabic" dir="rtl" lang="ar">{{ $verse->text }}</div>
                        <div class="mt-1" lang="{{ $filters['lang'] }}">
                            @if ($translation)
                                {{ $translation->text }}
                            @else
                                <span class="row-meta">No {{ $language }} text</span>
                            @endif
                        </div>
                        <div class="row-meta">
                            <span class="d-md-none">{{ $number }}</span>
                            {{ $selectedChapter ? '' : $titleOf($verse->chapter) }}
                            @if ($translation && !$translation->is_active)
                                <span class="badge bg-light-warning text-warning">{{ $language }} text hidden</span>
                            @endif
                        </div>
                    </td>
                    <td class="switch">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" aria-label="Visible: verse {{ $number }}"
                                @checked($verse->is_active) @cannot('active quran-verse') disabled @endcannot
                                onchange="toggleRow(this, '{{ route('cms.quran-verses.status', $verse->id) }}', '{{ csrf_token() }}')">
                        </div>
                    </td>
                    <td class="menu">
                        @canany(['view quran-verse-translations', 'update quran-verse'])
                            <x-cms.row-menu label="verse {{ $number }}">
                                @can('view quran-verse-translations')
                                    <li><a class="dropdown-item" href="{{ route('cms.quran-verse-translations.index', [$verse->id]) }}">Translations</a></li>
                                @endcan
                                @can('update quran-verse')
                                    <li><button type="button" class="dropdown-item" data-title="Arabic text of {{ $number }}" data-text="{{ $verse->text }}"
                                            data-url="{{ route('cms.quran-verses.update', $verse->id) }}"
                                            onclick="openEditModal(this.dataset)">Edit Arabic text</button></li>
                                @endcan
                            </x-cms.row-menu>
                        @endcanany
                    </td>
                </tr>
            @endforeach
        </x-cms.list>
    </div>

    {{-- Import --}}
    <div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 pb-0 pt-4 px-4">
                    <h4 class="modal-title fw-bold text-dark" id="importModalTitle">Import Verses</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    @if ($chapters->isEmpty())
                        <p class="mb-0">There are no chapters yet. <a href="{{ route('cms.quran-chapters.index') }}">Import chapters</a> first.</p>
                    @else
                        <label for="import_chapter" class="form-label fw-semibold">Chapter</label>
                        <select id="import_chapter" class="form-select rounded-3">
                            <option value="">All chapters ({{ $chapters->count() }})</option>
                            @foreach ($chapters as $chapter)
                                <option value="{{ $chapter->id }}" @selected($selectedChapter?->id === $chapter->id)>{{ $titleOf($chapter) }}
                                    ({{ $isComplete($chapter) ? 'done' : "{$chapter->verses_count} of {$chapter->no_of_verses}" }})</option>
                            @endforeach
                        </select>
                        <fieldset class="mt-3">
                            <legend class="form-label fw-semibold fs-6 mb-2">Languages</legend>
                            <div class="d-flex flex-wrap gap-3">
                                @foreach ($importLanguages as $key => $name)
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" name="import_languages" value="{{ $key }}"
                                            id="import_lang_{{ $key }}" checked>
                                        <label class="form-check-label" for="import_lang_{{ $key }}">{{ $name }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                        <p class="text-muted small mt-3 mb-0">
                            The chosen languages get the texts of the source again, also where a text was edited here. New verses
                            always get the Arabic text.
                        </p>
                    @endif
                </div>
                <div class="modal-footer border-0 pt-0 pb-4 px-4">
                    <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary rounded-3 px-4" @disabled($chapters->isEmpty())
                        data-import="{{ route('cms.quran-verses.import') }}" data-after="{{ $importsPage }}"
                        onclick="importVerses(this)">Import</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Edit the Arabic text --}}
    <div class="modal fade" id="editVerseModal" tabindex="-1" aria-labelledby="editVerseTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form class="modal-content border-0 shadow-lg rounded-4" onsubmit="saveVerse(this.dataset.url); return false;">
                <div class="modal-header border-0 pt-4 pb-0 px-4">
                    <h4 class="modal-title fw-bold text-dark" id="editVerseTitle"></h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <textarea id="edit_text" class="form-control rounded-3" rows="8" dir="rtl" aria-labelledby="editVerseTitle" required></textarea>
                </div>
                <div class="modal-footer border-0 pt-0 pb-4 px-4">
                    <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4">Save changes</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function importVerses(button) {
            const languages = $('[name=import_languages]:checked').map((_, box) => box.value).get();

            button.dataset.choice = JSON.stringify({
                chapter_id: $('#import_chapter').val(),
                // jQuery leaves an empty list out, and that would mean "all".
                languages: languages.length ? languages : ''
            });
            runImport(button);
        }

        function openEditModal(verse) {
            $('#editVerseTitle').text(verse.title);
            $('#edit_text').val(verse.text);
            $('#editVerseModal form').attr('data-url', verse.url);
            $('#editVerseModal').modal('show');
        }

        function saveVerse(url) {
            $.ajax({
                url: url,
                type: 'PUT',
                data: {
                    _token: "{{ csrf_token() }}",
                    text: $('#edit_text').val()
                },
                success: function(response) {
                    $('#editVerseModal').modal('hide');
                    toastr.success(response.message);
                    setTimeout(() => location.reload(), 800);
                },
                error: function(xhr) {
                    toastr.error(ajaxError(xhr, 'The change could not be saved.'));
                }
            });
        }
    </script>
@endpush
