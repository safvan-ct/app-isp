@extends('layouts.cms')

@php
    $byCollection = $books->groupBy('hadith_collection_id');
    // For the import dialog: {source: [{id, name, books: [{id, name}]}]}
    $importOptions = $books
        ->groupBy(fn($book) => $book->collection->type->value)
        ->map(fn($ofType) => $ofType->groupBy('hadith_collection_id')->values()->map(fn($ofCollection) => [
            'id' => $ofCollection[0]->collection->id,
            'name' => $ofCollection[0]->collection->name,
            'books' => $ofCollection->map(fn($book) => ['id' => $book->id, 'name' => "{$book->number}. {$book->name}"]),
        ]));
    $selectedBook = $books->firstWhere('id', $filters['book_id']);
    $selectedCollection = $byCollection->get($filters['collection_id'])?->first()->collection;
    // No column of dashes as long as hadiths are not imported.
    $hasHadiths = $stats['total_hadiths'] > 0;
    $cards = [
        ['Chapters', $stats['total_chapters']],
        ['Books with chapters', $stats['books']],
        ['Without an English title', $stats['without_english']],
        ['Visible to visitors', $stats['active_chapters'], ['url' => route('cms.hadith-chapters.index', array_filter(['status' => 'active', 'per_page' => $chapters->perPage()] + $filters)), 'visible' => true]],
    ];
@endphp

@push('styles')
    <style>
        .row-titles {
            display: grid;
            gap: 0.25rem 2rem;
            align-items: center;
        }

        @media (min-width: 768px) {
            .row-titles {
                grid-template-columns: 1fr 1fr;
            }
        }

        .cms-list .row-arabic {
            font-family: 'Amiri', serif;
            font-size: 1.15rem;
            line-height: 1.6;
        }
    </style>
@endpush

@section('content')
    <div class="hadith-page">
        <x-cms.hadith-head title="Hadith Chapters" :stats="$cards">
            <x-slot:actions>
                @can('update hadith-chapter')
                    <button data-bs-toggle="modal" data-bs-target="#importModal" class="btn btn-primary">Import chapters</button>
                @endcan
            </x-slot:actions>
        </x-cms.hadith-head>

        <x-cms.list :is-empty="$chapters->isEmpty()" :pages="$chapters" form="chapterFilters">
            @if ($books->isNotEmpty())
                <x-slot:filters>
                    {{-- The server filters here: there can be thousands of chapters. --}}
                    <form method="GET" action="{{ route('cms.hadith-chapters.index') }}" class="list-filters" id="chapterFilters">
                        <select class="form-select" name="collection_id" aria-label="Collection" style="max-width: 240px"
                            onchange="$('#filter_book').val(''); this.form.submit()">
                            <option value="">All collections</option>
                            @foreach ($byCollection->groupBy(fn($ofCollection) => $ofCollection->first()->collection->type->label()) as $label => $group)
                                <optgroup label="{{ $label }}">
                                    @foreach ($group as $ofCollection)
                                        <option value="{{ $ofCollection->first()->collection->id }}" @selected($selectedCollection?->id === $ofCollection->first()->collection->id)>
                                            {{ $ofCollection->first()->collection->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @if ($selectedCollection)
                            <select class="form-select" name="book_id" id="filter_book" aria-label="Book" style="max-width: 240px"
                                onchange="this.form.submit()">
                                <option value="">All books</option>
                                @foreach ($byCollection->get($selectedCollection->id) as $book)
                                    <option value="{{ $book->id }}" @selected($selectedBook?->id === $book->id)>
                                        {{ $book->number }}. {{ $book->name }}</option>
                                @endforeach
                            </select>
                        @endif
                        <select class="form-select" name="status" aria-label="Visibility" onchange="this.form.submit()">
                            <option value="">Visible and hidden</option>
                            <option value="active" @selected($filters['status'] === 'active')>Only visible</option>
                            <option value="inactive" @selected($filters['status'] === 'inactive')>Only hidden</option>
                        </select>
                        <input type="search" class="form-control" name="search" value="{{ $filters['search'] }}"
                            placeholder="Search title or number" aria-label="Search title or number">
                        <button class="btn btn-outline-primary">Search</button>
                        @if (array_filter($filters))
                            <a class="px-2" href="{{ route('cms.hadith-chapters.index', ['per_page' => $chapters->perPage()]) }}">Clear filters</a>
                        @endif
                    </form>
                </x-slot:filters>
            @endif

            <x-slot:head>
                <th>No.</th>
                <th>Chapter</th>
                @if ($hasHadiths)
                    <th class="num">Hadiths</th>
                @endif
                <th class="switch">Visible</th>
                <th><span class="visually-hidden">More</span></th>
            </x-slot:head>

            <x-slot:empty>
                @if ($filters['search'] || $filters['status'])
                    <p class="mb-0">No chapter matches these filters.</p>
                @elseif ($books->isEmpty())
                    <h5 class="fw-bold">There are no books yet</h5>
                    <p>Chapters belong to a book, so import those first.</p>
                    <a href="{{ route('cms.hadith-books.index') }}" class="btn btn-primary">Go to books</a>
                @else
                    <h5 class="fw-bold">{{ $selectedBook ? "{$selectedBook->name} has no chapters" : 'No chapters yet' }}</h5>
                    <p class="mb-0">
                        @if ($selectedCollection && !$selectedCollection->has_chapters)
                            The source of this collection has books, but no chapters inside them.
                        @else
                            Use <strong>Import chapters</strong> to load them from the source. Only sunnah.com has chapters.
                        @endif
                    </p>
                @endif
            </x-slot:empty>

            @foreach ($chapters as $chapter)
                @php
                    $arabic = $chapter->translations->firstWhere('lang', 'ar')?->name;
                @endphp
                <tr>
                    <td>{{ $chapter->chapter_number }}</td>
                    <td class="main">
                        <div class="row-titles">
                            <a class="row-title {{ $arabic === $chapter->name ? 'row-arabic' : '' }}"
                                href="{{ route('cms.hadith-verses.index', ['book_id' => $chapter->hadith_book_id, 'chapter_id' => $chapter->id]) }}"><bdi>{{ $chapter->name }}</bdi></a>
                            @if ($arabic && $arabic !== $chapter->name)
                                <div class="row-arabic" dir="rtl" lang="ar">{{ $arabic }}</div>
                            @endif
                        </div>
                        <div class="row-meta">
                            <span class="d-md-none">Chapter {{ $chapter->chapter_number }}</span>
                            {{ $selectedBook ? '' : $chapter->book->displayName() }}
                        </div>
                    </td>
                    @if ($hasHadiths)
                        <td class="num">{{ number_format($chapter->hadith_count ?? 0) }}</td>
                    @endif
                    <td class="switch">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" aria-label="Visible: {{ $chapter->name }}"
                                @checked($chapter->is_active) @cannot('active hadith-chapter') disabled @endcannot
                                onchange="toggleRow(this, '{{ route('cms.hadith-chapters.status', $chapter->id) }}', '{{ csrf_token() }}')">
                        </div>
                    </td>
                    <td class="menu">
                        @canany(['view hadith-chapter-translations', 'update hadith-chapter'])
                            <x-cms.row-menu :label="$chapter->name">
                                @can('view hadith-chapter-translations')
                                    <li><a class="dropdown-item"
                                            href="{{ route('cms.hadith-chapter-translations.index', [$chapter->id]) }}">Translations</a></li>
                                @endcan
                                @can('update hadith-chapter')
                                    <li><button type="button" class="dropdown-item"
                                            onclick="openEditModal({{ json_encode($chapter->only('id', 'chapter_number', 'name', 'slug', 'hadith_count', 'sort')) }})">Edit</button></li>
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
                    <h4 class="modal-title fw-bold text-dark" id="importModalTitle">Import Chapters</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="import_type" class="form-label fw-semibold">1. Source</label>
                        <select id="import_type" class="form-select rounded-3" onchange="fillImportCollections()">
                            @foreach ($types as $type)
                                <option value="{{ $type->value }}" @selected($selectedCollection?->type === $type)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div id="import_has_books">
                        <div class="mb-3">
                            <label for="import_collection" class="form-label fw-semibold">2. Collection (optional)</label>
                            <select id="import_collection" class="form-select rounded-3" onchange="fillImportBooks()"></select>
                        </div>
                        <label for="import_book" class="form-label fw-semibold">3. Book (optional)</label>
                        <select id="import_book" class="form-select rounded-3"></select>
                        <p class="text-muted small mt-3 mb-0">
                            Chapters are saved for every book that has them. Chapters that are already here get the
                            latest names; their sort order and active switch stay as they are. All collections can take
                            many minutes: follow the progress in
                            <a href="{{ route('cms.hadith-import-logs.index') }}" target="_blank">Import Logs</a>.
                        </p>
                    </div>

                    <p id="import_no_books" class="mb-0 d-none">
                        This source has no books yet.
                        <a href="{{ route('cms.hadith-books.index') }}">Import books</a> first.
                    </p>
                </div>
                <div class="modal-footer border-0 pt-0 pb-4 px-4">
                    <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="importSubmitBtn" onclick="importChapters()"
                        class="btn btn-primary rounded-3 px-4">Import</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Edit --}}
    <div class="modal fade" id="editChapterModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 pb-0 pt-4 px-4">
                    <div>
                        <h4 class="modal-title fw-bold text-dark" id="editModalTitle">Edit Hadith Chapter</h4>
                        <p class="text-muted small mb-0">Update chapter details and metadata</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <form id="editChapterForm">
                        <input type="hidden" id="edit_chapter_id">

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="modal_chapter_number" class="form-label fw-semibold">Chapter Number <span
                                        class="text-danger">*</span></label>
                                <input type="text" id="modal_chapter_number" class="form-control rounded-3"
                                    placeholder="e.g. 1 or 5B" maxlength="30" required>
                            </div>

                            <div class="col-md-8">
                                <label for="modal_chapter_name" class="form-label fw-semibold">Chapter Name
                                    <span class="text-danger">*</span></label>
                                <input type="text" id="modal_chapter_name" class="form-control rounded-3"
                                    placeholder="Chapter Name" required>
                            </div>

                            <div class="col-md-6">
                                <label for="modal_slug" class="form-label fw-semibold">Slug</label>
                                <input type="text" id="modal_slug" class="form-control rounded-3"
                                    placeholder="chapter-slug">
                            </div>

                            <div class="col-md-3">
                                <label for="modal_hadith_count" class="form-label fw-semibold">Hadiths Count</label>
                                <input type="number" id="modal_hadith_count" class="form-control rounded-3"
                                    placeholder="0">
                            </div>

                            <div class="col-md-3">
                                <label for="modal_sort" class="form-label fw-semibold">Sort Order</label>
                                <input type="number" id="modal_sort" class="form-control rounded-3" placeholder="1">
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer border-0 pt-0 pb-4 px-4 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" onclick="submitEditForm()" class="btn btn-primary rounded-3 px-4">Save
                        Changes</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const importOptions = @json($importOptions);

        $(document).ready(function() {
            // "Import chapters" in the import log opens this page with the same choice.
            const params = new URLSearchParams(location.search);
            if (params.has('import')) $('#import_type').val(params.get('import'));
            fillImportCollections();
            // The collection and book you are looking at are the likely choice.
            $('#import_collection').val("{{ $selectedCollection?->id }}");
            fillImportBooks();
            $('#import_book').val(params.get('import_book') || "{{ $selectedBook?->id }}");
            if (params.has('import')) $('#importModal').modal('show');
        });

        function fillImportCollections() {
            const collections = importOptions[$('#import_type').val()] || [];
            const select = $('#import_collection').empty();

            select.append(new Option('All collections (' + collections.length + ')', ''));
            collections.forEach(collection => select.append(new Option(collection.name, collection.id)));
            fillImportBooks();

            $('#import_has_books').toggleClass('d-none', !collections.length);
            $('#import_no_books').toggleClass('d-none', !!collections.length);
            $('#importSubmitBtn').prop('disabled', !collections.length);
        }

        // A collection has to be chosen before a book can be.
        function fillImportBooks() {
            const collection = (importOptions[$('#import_type').val()] || [])
                .find(item => String(item.id) === $('#import_collection').val());
            const books = collection ? collection.books : [];
            const select = $('#import_book').empty().prop('disabled', !collection);

            select.append(new Option(collection ? 'All books (' + books.length + ')' : 'All books', ''));
            books.forEach(book => select.append(new Option(book.name, book.id)));
        }

        function importChapters() {
            const btn = $('#importSubmitBtn');
            const book = $('#import_book').val();
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Importing...');

            $.ajax({
                url: "{{ route('cms.hadith-chapters.import') }}",
                type: 'POST',
                data: {
                    _token: "{{ csrf_token() }}",
                    type: $('#import_type').val(),
                    collection_id: $('#import_collection').val(),
                    book_id: book
                },
                success: function(response) {
                    $('#importModal').modal('hide');
                    const saved = response.new_count || response.updated_count;
                    toastr[saved ? 'success' : 'info'](response.message);
                    if (saved) response.warnings.slice(0, 3).forEach(w => toastr.warning(w));
                    showChapters(response.warnings.length ? 4000 : 1500);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Import');

                    // No answer from our own server: the import goes on without this page.
                    if (!xhr.responseJSON) {
                        toastr.warning('The connection was closed, but the import may still be running. Check Import Logs before you start it again.');
                        return;
                    }

                    toastr.error(ajaxError(xhr, 'Error during import.'));
                    (xhr.responseJSON.warnings || []).slice(0, 3).forEach(w => toastr.warning(w));

                    // Some books were imported before another one failed.
                    if (xhr.responseJSON.new_count || xhr.responseJSON.updated_count) showChapters(5000);
                }
            });
        }

        // The list of what was just imported.
        function showChapters(delay) {
            const filters = new URLSearchParams({
                collection_id: $('#import_collection').val(),
                book_id: $('#import_book').val()
            });
            setTimeout(() => location.href = "{{ route('cms.hadith-chapters.index') }}?" + filters, delay);
        }

        function openEditModal(chap) {
            $('#edit_chapter_id').val(chap.id);
            $('#modal_chapter_number').val(chap.chapter_number);
            $('#modal_chapter_name').val(chap.name);
            $('#modal_slug').val(chap.slug);
            $('#modal_hadith_count').val(chap.hadith_count ?? '');
            $('#modal_sort').val(chap.sort || 1);

            $('#editChapterModal').modal('show');
        }

        function submitEditForm() {
            const id = $('#edit_chapter_id').val();
            const name = $('#modal_chapter_name').val().trim();

            if (!name) {
                toastr.error('Chapter name is required.');
                return;
            }

            const data = {
                _token: "{{ csrf_token() }}",
                chapter_number: $('#modal_chapter_number').val(),
                name: name,
                slug: $('#modal_slug').val(),
                hadith_count: $('#modal_hadith_count').val(),
                sort: $('#modal_sort').val(),
            };

            const url = "{{ route('cms.hadith-chapters.update', ':id') }}".replace(':id', id);

            $.ajax({
                url: url,
                type: "PUT",
                data: data,
                success: function(response) {
                    $('#editChapterModal').modal('hide');
                    toastr.success(response.message || 'Chapter updated successfully');
                    setTimeout(() => location.reload(), 800);
                },
                error: function(xhr) {
                    toastr.error(ajaxError(xhr, 'Failed to update chapter.'));
                }
            });
        }

    </script>
@endpush
