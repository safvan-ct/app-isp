@extends('layouts.cms')

@php
    use App\Enums\HadithSetupState;

    // For the import dialog: {source: [{id, name}]}. Built here because @json() breaks on commas.
    $importOptions = $collections
        ->groupBy(fn($collection) => $collection->type->value)
        ->map(fn($group) => $group->map(fn($collection) => $collection->only('id', 'name')));
    // Imported here, and how many the source has when that differs: "6,678 of 7,276"
    $count = fn(int $imported, ?int $source) => match (true) {
        $source && $source !== $imported => number_format($imported) . ' of ' . number_format($source),
        default => $imported ? number_format($imported) : '–',
    };
    $waiting = $states->countBy(fn($state) => $state->value);
    // The import that comes next for the whole collection: chapters before hadiths.
    $next = collect([HadithSetupState::NEEDS_CHAPTERS, HadithSetupState::NEEDS_HADITHS])->first(fn($state) => $waiting->has($state->value));
    $importUrl = fn($state, $book = null) => route($state->route(), array_filter([
        'import' => $selected->type->value,
        'collection_id' => $selected->id,
        'import_book' => $book?->id,
    ]));
    $cards = [
        ['Books', $stats['total_books']],
        ['Hadiths imported', $stats['total_hadiths']],
        $next === HadithSetupState::NEEDS_CHAPTERS
            ? ['Waiting for chapters', $waiting['needs_chapters'], ['filter' => ['import', 'needs_chapters']]]
            : ['Waiting for hadiths', $waiting->get('needs_hadiths', 0), ['filter' => ['import', 'needs_hadiths']]],
        ['Visible to visitors', $stats['active_books'], ['filter' => ['visible', 'yes'], 'visible' => true]],
    ];
@endphp

@section('content')
    <div class="hadith-page">
        <x-cms.hadith-head title="Hadith Books" :stats="$cards">
            <x-slot:actions>
                @if ($next && Auth::user()->can($next->permission()))
                    <a href="{{ $importUrl($next) }}" class="btn btn-outline-primary">{{ str_replace('Import', 'Import all', $next->label()) }}</a>
                @endif
                @can('update hadith-book')
                    <button data-bs-toggle="modal" data-bs-target="#importModal" class="btn btn-primary">Import books</button>
                @endcan
            </x-slot:actions>
        </x-cms.hadith-head>

        <x-cms.list :is-empty="$books->isEmpty()">
            @if ($collections->isNotEmpty())
                <x-slot:filters>
                    <select class="form-select" style="max-width: 300px" aria-label="Collection"
                        onchange="location.href = '{{ route('cms.hadith-books.index') }}?collection_id=' + this.value">
                        <option value="" disabled @selected(!$selected)>Choose a collection</option>
                        @foreach ($collections->groupBy(fn($collection) => $collection->type->label()) as $label => $group)
                            <optgroup label="{{ $label }}">
                                @foreach ($group as $collection)
                                    <option value="{{ $collection->id }}" @selected($selected?->id === $collection->id)>
                                        {{ $collection->name }} ({{ $collection->books_count }})</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @if ($books->isNotEmpty())
                        <input type="search" class="form-control" data-filter="search" placeholder="Search name or number"
                            aria-label="Search name or number">
                        <select class="form-select" data-filter="import" aria-label="Import status">
                            <option value="">Any import status</option>
                            <option value="needs_chapters">Waiting for chapters</option>
                            <option value="needs_hadiths">Waiting for hadiths</option>
                            <option value="done">Done</option>
                        </select>
                        <select class="form-select" data-filter="visible" aria-label="Visibility">
                            <option value="">Visible and hidden</option>
                            <option value="yes">Only visible</option>
                            <option value="no">Only hidden</option>
                        </select>
                    @endif
                </x-slot:filters>
            @endif
            <x-slot:head>
                <th>No.</th>
                <th>Book</th>
                <th class="num">Hadiths</th>
                <th class="num">Chapters</th>
                <th class="step">Next step</th>
                <th>Visible</th>
                <th><span class="visually-hidden">More</span></th>
            </x-slot:head>

            <x-slot:empty>
                @if ($collections->isEmpty())
                    <h5 class="fw-bold">There are no collections yet</h5>
                    <p>Books belong to a collection, so import those first.</p>
                    <a href="{{ route('cms.hadith-collections.index') }}" class="btn btn-primary">Go to collections</a>
                @else
                    <h5 class="fw-bold">{{ $selected ? "{$selected->name} has no books yet" : 'No books yet' }}</h5>
                    <p class="mb-0">Use <strong>Import books</strong> to load them from the source.</p>
                @endif
            </x-slot:empty>

            @foreach ($books as $book)
                @php
                    $state = $states[$book->id];
                @endphp
                <tr data-row data-search="{{ Str::lower("{$book->number} {$book->name}") }}" data-import="{{ $state->filter() }}" data-visible="{{ $book->is_active ? 'yes' : 'no' }}">
                    <td>{{ $book->number }}</td>
                    <td class="main">
                        <a class="row-title"
                            href="{{ route($selected->has_chapters || $book->chapter_count ? 'cms.hadith-chapters.index' : 'cms.hadith-verses.index', ['book_id' => $book->id]) }}">{{ $book->name }}</a>
                        <div class="row-meta d-md-none">
                            Book {{ $book->number }}{{ $book->hadithTotal() ? ', ' . $count($book->imported_hadith_count, $book->hadith_count) . ' hadiths' : '' }}{{ $book->chapter_count ? ", {$book->chapter_count} chapters" : '' }}
                        </div>
                    </td>
                    <td class="num">
                        {{ $count($book->imported_hadith_count, $book->hadith_count) }}
                        @if ($book->hadith_start)
                            <div class="row-meta">No. {{ $book->hadith_start }}–{{ $book->hadith_end }}</div>
                        @endif
                    </td>
                    <td class="num">{{ $book->chapter_count ?: '–' }}</td>
                    <td class="step">
                        @if ($state->isWaiting() && Auth::user()->can($state->permission()))
                            <a class="btn btn-sm btn-outline-primary" href="{{ $importUrl($state, $book) }}">{{ $state->label() }}</a>
                        @else
                            {{ $state->label() }}
                        @endif
                    </td>
                    <td class="switch">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" aria-label="Visible: {{ $book->name }}"
                                @checked($book->is_active) @cannot('active hadith-book') disabled @endcannot
                                onchange="toggleRow(this, '{{ route('cms.hadith-books.status', $book->id) }}', csrfToken)">
                        </div>
                        @if ($book->auto_hidden)
                            <div class="row-meta" data-auto-hidden>No hadiths</div>
                        @endif
                    </td>
                    <td class="menu">
                        @canany(['view hadith-book-translations', 'update hadith-book'])
                            <x-cms.row-menu :label="$book->name">
                                @can('view hadith-book-translations')
                                    <li><a class="dropdown-item"
                                            href="{{ route('cms.hadith-book-translations.index', [$book->id]) }}">Translations</a></li>
                                @endcan
                                @can('update hadith-book')
                                    <li><button type="button" class="dropdown-item"
                                            onclick="openEditModal({{ json_encode($book->only('id', 'name', 'priority')) }})">Edit</button></li>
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
                    <h4 class="modal-title fw-bold text-dark" id="importModalTitle">Import Books</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label for="import_type" class="form-label fw-semibold">1. Source</label>
                        <select id="import_type" class="form-select rounded-3" onchange="fillImportCollections()">
                            @foreach ($types as $type)
                                <option value="{{ $type->value }}" @selected(($selected?->type ?? $types[0]) === $type)>
                                    {{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div id="import_has_collections">
                        <label for="import_collection" class="form-label fw-semibold">2. Collection (optional)</label>
                        <select id="import_collection" class="form-select rounded-3"></select>
                        <p class="text-muted small mt-3 mb-0">
                            New books are added. Books that are already here get the latest names and counts; their
                            priority and active switch stay as they are. All collections can take a few minutes.
                        </p>
                    </div>

                    <p id="import_no_collections" class="mb-0 d-none">
                        This source has no collections yet.
                        <a href="{{ route('cms.hadith-collections.index') }}">Import collections</a> first.
                    </p>
                </div>
                <div class="modal-footer border-0 pt-0 pb-4 px-4">
                    <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" id="importSubmitBtn" onclick="importBooks()"
                        class="btn btn-primary rounded-3 px-4">Import</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Edit --}}
    <div class="modal fade" id="editBookModal" tabindex="-1" aria-labelledby="editModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 pb-0 pt-4 px-4">
                    <h4 class="modal-title fw-bold text-dark" id="editModalTitle">Edit Book</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="editBookForm" onsubmit="submitEditForm(); return false;">
                    <div class="modal-body p-4">
                        <input type="hidden" id="edit_book_id">

                        <div class="mb-3">
                            <label for="modal_book_name" class="form-label fw-semibold">Name <span
                                    class="text-danger">*</span></label>
                            <input type="text" id="modal_book_name" class="form-control rounded-3" maxlength="191" required>
                            <div class="form-text">The next import of this collection puts the name of the source back.</div>
                        </div>

                        <div>
                            <label for="modal_priority" class="form-label fw-semibold">Priority (order in the list)</label>
                            <input type="number" id="modal_priority" class="form-control rounded-3" min="0" required>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0 pb-4 px-4">
                        <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary rounded-3 px-4">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const csrfToken = "{{ csrf_token() }}";
        const importOptions = @json($importOptions);

        $(document).ready(function() {
            // "Import books again" in the import log opens this page with the same choice.
            const params = new URLSearchParams(location.search);
            if (params.has('import')) {
                $('#import_type').val(params.get('import'));
            }
            fillImportCollections();
            // The collection you are looking at is the likely choice.
            $('#import_collection').val(params.get('collection_id') || '');
            if (params.has('import')) $('#importModal').modal('show');
        });

        function fillImportCollections() {
            const options = importOptions[$('#import_type').val()] || [];
            const select = $('#import_collection').empty();

            select.append(new Option('All collections (' + options.length + ')', ''));
            options.forEach(collection => select.append(new Option(collection.name, collection.id)));

            $('#import_has_collections').toggleClass('d-none', !options.length);
            $('#import_no_collections').toggleClass('d-none', !!options.length);
            $('#importSubmitBtn').prop('disabled', !options.length);
        }

        function importBooks() {
            const btn = $('#importSubmitBtn');
            const collection = $('#import_collection').val();
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Importing...');

            $.ajax({
                url: "{{ route('cms.hadith-books.import') }}",
                type: 'POST',
                data: {
                    _token: csrfToken,
                    type: $('#import_type').val(),
                    collection_id: collection
                },
                success: function(response) {
                    $('#importModal').modal('hide');
                    toastr.success(response.message);
                    response.warnings.slice(0, 3).forEach(w => toastr.warning(w));
                    showBooks(collection, response.warnings.length ? 4000 : 1500);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Import');
                    const response = xhr.responseJSON || {};
                    toastr.error(ajaxError(xhr, 'Error during import.'));
                    (response.warnings || []).slice(0, 3).forEach(w => toastr.warning(w));

                    // Some collections were imported before another one failed.
                    if (response.new_count || response.updated_count) showBooks(collection, 5000);
                }
            });
        }

        function showBooks(collection, delay) {
            const url = "{{ route('cms.hadith-books.index') }}";
            setTimeout(() => location.href = collection ? url + '?collection_id=' + collection : url, delay);
        }

        function openEditModal(book) {
            $('#edit_book_id').val(book.id);
            $('#modal_book_name').val(book.name);
            $('#modal_priority').val(book.priority);
            $('#editBookModal').modal('show');
        }

        function submitEditForm() {
            $.ajax({
                url: "{{ route('cms.hadith-books.update', ':id') }}".replace(':id', $('#edit_book_id').val()),
                type: 'PUT',
                data: {
                    _token: csrfToken,
                    name: $('#modal_book_name').val().trim(),
                    priority: $('#modal_priority').val()
                },
                success: function(response) {
                    $('#editBookModal').modal('hide');
                    toastr.success(response.message);
                    setTimeout(() => location.reload(), 1000);
                },
                error: function(xhr) {
                    toastr.error(ajaxError(xhr, 'Failed to update book.'));
                }
            });
        }
    </script>
@endpush
