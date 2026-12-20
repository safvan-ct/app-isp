@extends('layouts.cms')

@php
    // Imported here, and how many the source has when that differs: "6,678 of 7,276"
    $count = fn(int $imported, ?int $source) => match (true) {
        $source && $source !== $imported => number_format($imported) . ' of ' . number_format($source),
        default => $imported ? number_format($imported) : '–',
    };
    $waiting = $states->countBy(fn($state) => $state->filter());
    $stats = [
        ['Collections', $collections->count()],
        ['With books', $collections->where('books_count', '>', 0)->count()],
        ['Waiting for books', $waiting->get('needs_books', 0), ['filter' => ['import', 'needs_books']]],
        ['Visible to visitors', $collections->where('is_active', true)->count(), ['filter' => ['visible', 'yes'], 'visible' => true]],
    ];
@endphp

@push('styles')
    <style>
        .source-option {
            cursor: pointer;
            border: 1px solid var(--desert-dune);
        }

        .btn-check:checked+.source-option {
            border-color: var(--bs-primary);
            box-shadow: 0 0 0 1px var(--bs-primary);
        }

        .btn-check:focus-visible+.source-option {
            outline: 2px solid var(--bs-primary);
            outline-offset: 2px;
        }
    </style>
@endpush

@section('content')
    <div class="list-page">
        <x-cms.list-head title="Hadith Collections" :stats="$stats">
            <x-slot:actions>
                @can('store hadith-collection')
                    <button onclick="openCollectionModal()" class="btn btn-outline-primary">Add by hand</button>
                @endcan
                @can('update hadith-collection')
                    <button data-bs-toggle="modal" data-bs-target="#importModal" class="btn btn-primary">Import collections</button>
                @endcan
            </x-slot:actions>
        </x-cms.list-head>

        <x-cms.list :is-empty="$collections->isEmpty()">
            @if ($collections->isNotEmpty())
                <x-slot:filters>
                    <input type="search" class="form-control" data-filter="search" placeholder="Search name"
                        aria-label="Search name">
                    <select class="form-select" data-filter="source" aria-label="Source">
                        <option value="">All sources</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}
                                ({{ $collections->where('type', $type)->count() }})</option>
                        @endforeach
                    </select>
                    <select class="form-select" data-filter="import" aria-label="Import status">
                        <option value="">Any import status</option>
                        <option value="needs_books">Waiting for books ({{ $waiting->get('needs_books', 0) }})</option>
                        <option value="needs_chapters">Waiting for chapters ({{ $waiting->get('needs_chapters', 0) }})</option>
                        <option value="needs_hadiths">Waiting for hadiths ({{ $waiting->get('needs_hadiths', 0) }})</option>
                        <option value="done">Done ({{ $waiting->get('done', 0) }})</option>
                        <option value="nothing">Nothing to import ({{ $waiting->get('nothing', 0) }})</option>
                    </select>
                    <select class="form-select" data-filter="visible" aria-label="Visibility">
                        <option value="">Visible and hidden</option>
                        <option value="yes">Only visible</option>
                        <option value="no">Only hidden</option>
                    </select>
                </x-slot:filters>
            @endif

            <x-slot:head>
                <th>Collection</th>
                <th class="num">Books</th>
                <th class="num">Chapters</th>
                <th class="num">Hadiths</th>
                <th class="step">Next step</th>
                <th>Visible</th>
                <th><span class="visually-hidden">More</span></th>
            </x-slot:head>

            <x-slot:empty>
                <h5 class="fw-bold">Start by importing collections</h5>
                <p>Choose sunnah.com, hadithapi.com or the JSON files of this project.</p>
                @can('update hadith-collection')
                    <button data-bs-toggle="modal" data-bs-target="#importModal" class="btn btn-primary">Import collections</button>
                @endcan
            </x-slot:empty>

            @foreach ($collections as $collection)
                @php
                    $state = $states[$collection->id];
                    $facts = array_filter([
                        $collection->book_count ? number_format($collection->book_count) . ' books' : null,
                        $collection->chapter_count ? number_format($collection->chapter_count) . ' chapters' : null,
                        $collection->available_hadith || $collection->imported_hadith_count ? $count($collection->imported_hadith_count, $collection->available_hadith) . ' hadiths' : null,
                    ]);
                @endphp
                <tr data-row data-search="{{ Str::lower("{$collection->name} {$collection->slug} {$collection->writer}") }}"
                    data-source="{{ $collection->type->value }}" data-import="{{ $state->filter() }}" data-visible="{{ $collection->is_active ? 'yes' : 'no' }}">
                    <td class="main">
                        @can('view hadith-books')
                            <a class="row-title"
                                href="{{ route('cms.hadith-books.index', ['collection_id' => $collection->id]) }}">{{ $collection->name }}</a>
                        @else
                            <span class="row-title">{{ $collection->name }}</span>
                        @endcan
                        <div class="row-meta">
                            {{ implode(', ', array_filter([$collection->type->label(), $collection->writer])) }}
                            <span class="d-block d-md-none">{{ implode(', ', $facts) }}</span>
                        </div>
                    </td>
                    <td class="num">{{ $collection->book_count ? number_format($collection->book_count) : '–' }}</td>
                    <td class="num">{{ $collection->chapter_count ? number_format($collection->chapter_count) : '–' }}</td>
                    <td class="num">{{ $count($collection->imported_hadith_count, $collection->available_hadith) }}</td>
                    <td class="step">
                        @if ($state->isWaiting() && Auth::user()->can($state->permission()))
                            <a class="btn btn-sm btn-outline-primary"
                                href="{{ route($state->route(), ['import' => $collection->type->value, 'collection_id' => $collection->id]) }}">{{ $state->label() }}</a>
                        @else
                            {{ $state->label() }}
                        @endif
                    </td>
                    <td class="switch">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch"
                                aria-label="Visible: {{ $collection->name }} ({{ $collection->type->label() }})" @checked($collection->is_active)
                                @cannot('active hadith-collection') disabled @endcannot
                                onchange="toggleRow(this, '{{ route('cms.hadith-collections.status', $collection->id) }}', csrfToken)">
                        </div>
                        @if ($collection->auto_hidden)
                            <div class="row-meta" data-auto-hidden>No hadiths</div>
                        @endif
                    </td>
                    <td class="menu">
                        @canany(['view hadith-collection-translations', 'update hadith-collection', 'delete hadith-collection'])
                            <x-cms.row-menu :label="$collection->name">
                                @can('view hadith-collection-translations')
                                    <li><a class="dropdown-item"
                                            href="{{ route('cms.hadith-collection-translations.index', [$collection->id]) }}">Translations</a></li>
                                @endcan
                                @can('update hadith-collection')
                                    <li><button type="button" class="dropdown-item"
                                            onclick="openCollectionModal({{ json_encode($collection->only('id', 'name', 'slug', 'writer', 'priority')) }})">Edit</button></li>
                                @endcan
                                @can('delete hadith-collection')
                                    <li><button type="button" class="dropdown-item text-danger" data-url="{{ route('cms.hadith-collections.destroy', $collection->id) }}"
                                            data-name="{{ $collection->name }} ({{ $collection->type->label() }})"
                                            data-content="{{ number_format($collection->books_count) }} books, {{ number_format($collection->chapter_count) }} chapters and {{ number_format($collection->imported_hadith_count) }} hadiths"
                                            onclick="openDeleteModal(this)">Delete</button></li>
                                @endcan
                            </x-cms.row-menu>
                        @endcanany
                    </td>
                </tr>
            @endforeach
        </x-cms.list>
    </div>

    {{-- Import Modal: choose the source --}}
    <div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="importForm" class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 pb-0 pt-4 px-4">
                    <h4 class="modal-title fw-bold text-dark" id="importModalTitle">Import Collections</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4">
                    <p class="text-muted">Where do you want to import from?</p>

                    <div class="d-grid gap-2">
                        @foreach ($types as $type)
                            <div>
                                <input type="radio" class="btn-check" name="import_type" id="import_{{ $type->value }}"
                                    value="{{ $type->value }}" @checked($loop->first)>
                                <label class="source-option d-block rounded-3 p-3" for="import_{{ $type->value }}">
                                    <span class="fw-bold text-dark d-block">{{ $type->label() }}</span>
                                    <span class="text-muted small">{{ $type->description() }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>

                    <p class="text-muted small mt-3 mb-0">Importing again updates names, descriptions and counts from the
                        source. Priority, the on/off switch and other languages are kept.</p>
                </div>

                <div class="modal-footer border-0 pt-0 pb-4 px-4 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" id="importSubmitBtn" class="btn btn-primary rounded-3 px-4">Import</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Add / Edit Modal --}}
    <div class="modal fade" id="collectionModal" tabindex="-1" aria-labelledby="collectionModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="collectionForm" class="modal-content border-0 shadow-lg rounded-4">
                <div class="modal-header border-0 pb-0 pt-4 px-4">
                    <h4 class="modal-title fw-bold text-dark" id="collectionModalTitle">Add Collection</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4">
                    <input type="hidden" id="collection_id">

                    <div class="row g-3">
                        <div class="col-12">
                            <label for="collection_name" class="form-label fw-semibold">Name <span
                                    class="text-danger">*</span></label>
                            <input type="text" id="collection_name" class="form-control rounded-3" maxlength="191"
                                placeholder="e.g. Sahih al-Bukhari" required>
                        </div>

                        <div class="col-12">
                            <label for="collection_writer" class="form-label fw-semibold">Writer</label>
                            <input type="text" id="collection_writer" class="form-control rounded-3" maxlength="191"
                                placeholder="e.g. Imam al-Bukhari">
                        </div>

                        <div class="col-md-8">
                            <label for="collection_slug" class="form-label fw-semibold">Slug <span
                                    class="text-danger">*</span></label>
                            <input type="text" id="collection_slug" class="form-control rounded-3" maxlength="191"
                                placeholder="e.g. sahih-al-bukhari" required>
                            <small class="text-muted">Used in API links. It cannot be changed later.</small>
                        </div>

                        <div class="col-md-4">
                            <label for="collection_priority" class="form-label fw-semibold">Priority Order</label>
                            <input type="number" id="collection_priority" class="form-control rounded-3" min="0"
                                placeholder="Auto">
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-0 pt-0 pb-4 px-4 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4">Save</button>
                </div>
            </form>
        </div>
    </div>

    @can('delete hadith-collection')
        <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header border-0 pb-0 pt-4 px-4">
                        <h4 class="modal-title fw-bold text-dark" id="deleteModalTitle"></h4>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <p class="mb-0">This deletes <strong id="deleteModalContent"></strong>, with their translations. It cannot be undone.</p>
                    </div>
                    <div class="modal-footer border-0 pt-0 pb-4 px-4 d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" id="deleteSubmitBtn" class="btn btn-danger rounded-3 px-4" onclick="deleteCollection(this)">Delete</button>
                    </div>
                </div>
            </div>
        </div>
    @endcan
@endsection

@push('scripts')
    <script>
        const csrfToken = "{{ csrf_token() }}";

        $(document).ready(function() {
            // Suggest a slug while typing the name of a new collection
            $('#collection_name').on('input', function() {
                if (!$('#collection_id').val()) {
                    $('#collection_slug').val(
                        $(this).val().toLowerCase().replace(/['’‘`]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '')
                    );
                }
            });

            $('#importForm').on('submit', function(event) {
                event.preventDefault();
                importCollections();
            });

            $('#collectionForm').on('submit', function(event) {
                event.preventDefault();
                saveCollection();
            });
        });

        function openCollectionModal(collection = null) {
            $('#collectionModalTitle').text(collection ? 'Edit Collection' : 'Add Collection');
            $('#collection_id').val(collection ? collection.id : '');
            $('#collection_name').val(collection ? collection.name : '');
            $('#collection_slug').val(collection ? collection.slug : '').prop('disabled', !!collection);
            $('#collection_writer').val(collection ? collection.writer || '' : '');
            $('#collection_priority').val(collection ? collection.priority : '');
            $('#collectionModal').modal('show');
        }

        function saveCollection() {
            const id = $('#collection_id').val();
            const priority = $('#collection_priority').val();
            const data = {
                _token: csrfToken,
                name: $('#collection_name').val().trim(),
                writer: $('#collection_writer').val().trim()
            };

            if (!id) data.slug = $('#collection_slug').val();
            if (priority !== '') data.priority = priority;

            $.ajax({
                url: id ? "{{ route('cms.hadith-collections.update', ':id') }}".replace(':id', id) :
                    "{{ route('cms.hadith-collections.store') }}",
                type: id ? 'PUT' : 'POST',
                data: data,
                success: function(response) {
                    $('#collectionModal').modal('hide');
                    toastr.success(response.message);
                    reloadSoon();
                },
                error: function(xhr) {
                    toastr.error(ajaxError(xhr, 'Failed to save the collection.'));
                }
            });
        }

        function openDeleteModal(button) {
            $('#deleteModalTitle').text(`Delete ${button.dataset.name}?`);
            $('#deleteModalContent').text(button.dataset.content);
            $('#deleteSubmitBtn').data('url', button.dataset.url);
            $('#deleteModal').modal('show');
        }

        function deleteCollection(button) {
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Deleting...';

            $.ajax({
                url: $(button).data('url'),
                type: 'DELETE',
                data: {
                    _token: csrfToken
                },
                success: function(response) {
                    $('#deleteModal').modal('hide');
                    toastr.success(response.message);
                    reloadSoon();
                },
                error: function(xhr) {
                    button.disabled = false;
                    button.textContent = 'Delete';
                    toastr.error(ajaxError(xhr, 'Failed to delete the collection.'));
                }
            });
        }

        function importCollections() {
            const btn = $('#importSubmitBtn');
            const originalHtml = btn.html();
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Importing...');

            $.ajax({
                url: "{{ route('cms.hadith-collections.import') }}",
                type: 'POST',
                data: {
                    _token: csrfToken,
                    type: $('input[name=import_type]:checked').val()
                },
                success: function(response) {
                    $('#importModal').modal('hide');
                    toastr.success(response.message);
                    response.warnings.forEach(w => toastr.warning(w));
                    reloadSoon(response.warnings.length ? 5000 : 2000);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html(originalHtml);
                    toastr.error(ajaxError(xhr, 'Error during import.'));
                }
            });
        }

        function reloadSoon(delay = 1000) {
            setTimeout(() => location.reload(), delay);
        }
    </script>
@endpush
