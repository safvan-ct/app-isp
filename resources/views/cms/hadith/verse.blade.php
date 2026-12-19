@extends('layouts.cms')

@php
    $selectedBook = $books->firstWhere('id', $filters['book_id']);
    $selectedCollection = $books->firstWhere('hadith_collection_id', $filters['collection_id'])?->collection;
    $selectedChapter = $chapters->firstWhere('id', $filters['chapter_id']);
    $cards = [
        ['Hadiths', $stats['total_verses']],
        ['Books with hadiths', $stats['books']],
        ['Without an English text', $stats['without_english']],
        ['Visible to visitors', $stats['active_verses'], ['url' => route('cms.hadith-verses.index', array_filter(['status' => 'active', 'per_page' => $verses->perPage()] + $filters)), 'visible' => true]],
    ];
@endphp

@section('content')
    <div class="hadith-page">
        <x-cms.hadith-head title="Hadith Verses" :stats="$cards">
            <x-slot:actions>
                @can('update hadith-verse')
                    <button data-bs-toggle="modal" data-bs-target="#importModal" class="btn btn-primary">Import hadiths</button>
                @endcan
            </x-slot:actions>
        </x-cms.hadith-head>

        <x-cms.list :is-empty="$verses->isEmpty()" :pages="$verses" form="verseFilters">
            @if ($books->isNotEmpty())
                <x-slot:filters>
                    <form method="GET" action="{{ route('cms.hadith-verses.index') }}" class="list-filters" id="verseFilters">
                        <x-cms.hadith-book-filter :books="$books" :collection="$selectedCollection" :book="$selectedBook" />
                        @if ($chapters->isNotEmpty())
                            <select class="form-select" name="chapter_id" id="filter_chapter" aria-label="Chapter" style="max-width: 240px"
                                onchange="this.form.submit()">
                                <option value="">All chapters</option>
                                @foreach ($chapters as $chapter)
                                    <option value="{{ $chapter->id }}" @selected($selectedChapter?->id === $chapter->id)>
                                        {{ $chapter->chapter_number }}. {{ Str::limit($chapter->name, 80) }}</option>
                                @endforeach
                            </select>
                        @endif
                        <select class="form-select" name="status" aria-label="Visibility" onchange="this.form.submit()">
                            <option value="">Visible and hidden</option>
                            <option value="active" @selected($filters['status'] === 'active')>Only visible</option>
                            <option value="inactive" @selected($filters['status'] === 'inactive')>Only hidden</option>
                        </select>
                        <input type="search" class="form-control" name="search" value="{{ $filters['search'] }}"
                            placeholder="Search number or text" aria-label="Search number or text">
                        <button class="btn btn-outline-primary">Search</button>
                        @if (array_filter($filters))
                            <a class="px-2" href="{{ route('cms.hadith-verses.index', ['per_page' => $verses->perPage()]) }}">Clear filters</a>
                        @endif
                    </form>
                </x-slot:filters>
            @endif

            <x-slot:head>
                <th>No.</th>
                <th>Hadith</th>
                <th>Grading</th>
                <th class="switch">Visible</th>
                <th><span class="visually-hidden">More</span></th>
            </x-slot:head>

            <x-slot:empty>
                @if ($filters['search'] || $filters['status'])
                    <p class="mb-0">No hadith matches these filters.</p>
                @elseif ($books->isEmpty())
                    <h5 class="fw-bold">There are no books yet</h5>
                    <p>Hadiths belong to a book, so import those first.</p>
                    <a href="{{ route('cms.hadith-books.index') }}" class="btn btn-primary">Go to books</a>
                @else
                    <h5 class="fw-bold">
                        {{ $selectedChapter ? 'This chapter has no hadiths yet' : ($selectedBook ? "{$selectedBook->name} has no hadiths yet" : 'No hadiths yet') }}
                    </h5>
                    <p class="mb-0">Use <strong>Import hadiths</strong> to load them from the source.</p>
                @endif
            </x-slot:empty>

            @foreach ($verses as $verse)
                @php
                    $english = $verse->translations->firstWhere('lang', 'en');
                    $number = $verse->hadith_number ?? 'without number';
                    $place = array_filter([
                        $selectedBook ? null : $verse->book->displayName(),
                        $verse->chapter && !$selectedChapter ? "Chapter {$verse->chapter->chapter_number}: " . Str::limit($verse->chapter->name, 90) : null,
                    ]);
                @endphp
                <tr>
                    <td>{{ $verse->hadith_number ?? '–' }}</td>
                    <td class="main">
                        <div class="row-titles">
                            <div>
                                @if ($english)
                                    {{ Str::limit(trim("{$english->narrator} {$english->text}"), 170) }}
                                @else
                                    <span class="row-meta">No English text</span>
                                @endif
                            </div>
                            <div class="row-arabic" dir="rtl" lang="ar">{{ Str::limit($verse->text, 150) }}</div>
                        </div>
                        <div class="row-meta">
                            <span class="d-md-none">Hadith {{ $number }}{{ $verse->status ? ", {$verse->status}" : '' }}</span>
                            {{ implode(', ', $place) }}
                        </div>
                    </td>
                    <td>
                        {{ $verse->status ? Str::limit($verse->status, 40) : '–' }}
                        @if ($verse->graded_by)
                            <div class="row-meta">{{ $verse->graded_by }}</div>
                        @endif
                    </td>
                    <td class="switch">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" aria-label="Visible: hadith {{ $number }}"
                                @checked($verse->is_active) @cannot('active hadith-verse') disabled @endcannot
                                onchange="toggleRow(this, '{{ route('cms.hadith-verses.status', $verse->id) }}', '{{ csrf_token() }}')">
                        </div>
                    </td>
                    <td class="menu">
                        @canany(['view hadith-verse-translations', 'update hadith-verse'])
                            <x-cms.row-menu label="hadith {{ $number }}">
                                @can('view hadith-verse-translations')
                                    <li><a class="dropdown-item"
                                            href="{{ route('cms.hadith-verse-translations.index', [$verse->id]) }}">Translations</a></li>
                                @endcan
                                @can('update hadith-verse')
                                    <li><button type="button" class="dropdown-item"
                                            onclick="openEditModal({{ json_encode($verse->only('id', 'hadith_number', 'volume', 'status', 'graded_by', 'heading', 'text')) }})">Edit</button></li>
                                @endcan
                            </x-cms.row-menu>
                        @endcanany
                    </td>
                </tr>
            @endforeach
        </x-cms.list>
    </div>

    <x-cms.hadith-import what="Hadiths" :url="route('cms.hadith-verses.import')" :list="route('cms.hadith-verses.index')" :books="$books"
        :types="$types" :collection="$selectedCollection" :book="$selectedBook">
        Import the chapters first, so that every hadith gets its chapter. Hadiths that are already here get the latest
        texts; their visible switch stays as it is. A whole collection can take several minutes: follow the progress in
    </x-cms.hadith-import>

    {{-- Edit --}}
    <div class="modal fade" id="editVerseModal" tabindex="-1" aria-labelledby="editVerseTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form class="modal-content border-0 shadow-lg rounded-4" onsubmit="submitEdit(); return false;">
                <div class="modal-header border-0 pt-4 pb-0 px-4">
                    <h4 class="modal-title fw-bold text-dark" id="editVerseTitle">Edit Hadith</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" id="edit_verse_id">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="edit_hadith_number" class="form-label fw-semibold">Number</label>
                            <input type="text" id="edit_hadith_number" class="form-control rounded-3" maxlength="100"
                                placeholder="e.g. 1 or 8 a">
                        </div>
                        <div class="col-md-2">
                            <label for="edit_volume" class="form-label fw-semibold">Volume</label>
                            <input type="number" id="edit_volume" class="form-control rounded-3" min="0">
                        </div>
                        <div class="col-md-4">
                            <label for="edit_status" class="form-label fw-semibold">Grading</label>
                            <input type="text" id="edit_status" class="form-control rounded-3" placeholder="e.g. Sahih">
                        </div>
                        <div class="col-md-3">
                            <label for="edit_graded_by" class="form-label fw-semibold">Graded by</label>
                            <input type="text" id="edit_graded_by" class="form-control rounded-3" maxlength="191">
                        </div>
                        <div class="col-12">
                            <label for="edit_heading" class="form-label fw-semibold">Arabic heading</label>
                            <input type="text" id="edit_heading" class="form-control rounded-3" dir="rtl">
                        </div>
                        <div class="col-12">
                            <label for="edit_text" class="form-label fw-semibold">Arabic text <span
                                    class="text-danger">*</span></label>
                            <textarea id="edit_text" class="form-control rounded-3" dir="rtl" rows="8" required></textarea>
                        </div>
                    </div>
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
        const editFields = ['hadith_number', 'volume', 'status', 'graded_by', 'heading', 'text'];

        function openEditModal(verse) {
            $('#edit_verse_id').val(verse.id);
            editFields.forEach(field => $('#edit_' + field).val(verse[field] ?? ''));
            $('#editVerseModal').modal('show');
        }

        function submitEdit() {
            const data = { _token: "{{ csrf_token() }}" };
            editFields.forEach(field => data[field] = $('#edit_' + field).val());

            $.ajax({
                url: "{{ route('cms.hadith-verses.update', ':id') }}".replace(':id', $('#edit_verse_id').val()),
                type: 'PUT',
                data: data,
                success: function(response) {
                    $('#editVerseModal').modal('hide');
                    toastr.success(response.message);
                    setTimeout(() => location.reload(), 800);
                },
                error: function(xhr) {
                    toastr.error(ajaxError(xhr, 'Failed to update hadith.'));
                }
            });
        }
    </script>
@endpush
