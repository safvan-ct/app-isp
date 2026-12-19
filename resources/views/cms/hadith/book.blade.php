@extends('layouts.cms')

@push('styles')
    <style>
        .stats-card {
            border: none;
            border-radius: 16px;
            background: #ffffff;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stats-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .stats-icon-bg {
            width: 54px;
            height: 54px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
        }

        .book-card {
            border: 1px solid rgba(0, 0, 0, 0.06);
            border-radius: 16px;
            background: #ffffff;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
            transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
            position: relative;
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .book-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.08);
            border-color: rgba(99, 102, 241, 0.2);
        }

        .book-card-header {
            padding: 1.25rem 1.25rem 0.75rem;
            border-bottom: 1px dashed #f0f0f0;
        }

        .book-card-body {
            padding: 1.25rem;
            flex: 1;
        }

        .book-card-footer {
            padding: 1rem 1.25rem;
            background: #fafafa;
            border-top: 1px solid #f0f0f0;
            border-bottom-left-radius: 16px;
            border-bottom-right-radius: 16px;
        }

        .badge-abbr {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: #fff;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 8px;
            letter-spacing: 0.5px;
        }

        .badge-status-sahih {
            background: #ecfdf5;
            color: #059669;
            border: 1px solid #a7f3d0;
        }

        .badge-status-sunan {
            background: #eff6ff;
            color: #2563eb;
            border: 1px solid #bfdbfe;
        }

        .badge-status-jami {
            background: #fef3c7;
            color: #d97706;
            border: 1px solid #fde68a;
        }

        .badge-status-collection {
            background: #f3e8ff;
            color: #7c3aed;
            border: 1px solid #ddd6fe;
        }

        .filter-btn {
            border-radius: 20px;
            padding: 6px 16px;
            font-weight: 500;
            font-size: 0.875rem;
            border: 1px solid #e5e7eb;
            background: #ffffff;
            color: #4b5563;
            transition: all 0.2s ease;
        }

        .filter-btn.active,
        .filter-btn:hover {
            background: #4f46e5;
            color: #ffffff;
            border-color: #4f46e5;
        }

        .custom-switch .form-check-input {
            width: 2.75em;
            height: 1.4em;
            cursor: pointer;
        }

        .import-btn-gradient {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border: none;
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
            border-radius: 10px;
            padding: 8px 18px;
            font-weight: 600;
            transition: all 0.25s ease;
        }

        .import-btn-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(16, 185, 129, 0.4);
            color: white;
        }

        .search-box-custom {
            position: relative;
        }

        .search-box-custom input {
            padding-left: 40px;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            height: 42px;
        }

        .search-box-custom i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 18px;
        }

        .view-btn {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid #e5e7eb;
            background: #fff;
            color: #6b7280;
        }

        .view-btn.active {
            background: #4f46e5;
            color: #fff;
            border-color: #4f46e5;
        }
    </style>
@endpush

@section('content')
    <x-cms.page-header title="Hadith Books" :breadcrumb="[['label' => 'Dashboard', 'link' => route('cms.dashboard')], ['label' => 'Hadith Books']]" />

    @php
        $selected = $collections->firstWhere('id', $selectedCollectionId);
        // For the import dialog: {source: [{id, name}]}. Built here because @json() breaks on commas.
        $importOptions = $collections
            ->groupBy(fn($collection) => $collection->type->value)
            ->map(fn($group) => $group->map(fn($collection) => $collection->only('id', 'name')));
        $cards = [
            ['Books in this Collection', 'ti-book', 'primary', number_format($stats['total_books'])],
            ['Hadiths', 'ti-notes', 'success', $stats['total_hadiths'] ? number_format($stats['total_hadiths']) : '–'],
            ['Active', 'ti-circle-check', 'warning', $stats['active_books'] . ' / ' . $stats['total_books']],
            ['Books in all Collections', 'ti-folders', 'info', number_format($stats['all_books'])],
        ];
        $range = fn($book) => $book->hadith_start ? "{$book->hadith_start}–{$book->hadith_end}" : '–';
        $count = fn($value) => $value === null ? '–' : number_format($value);
    @endphp

    {{-- Stats Cards Bar --}}
    <div class="row g-3 mb-4">
        @foreach ($cards as [$label, $icon, $color, $value])
            <div class="col-xl-3 col-md-6">
                <div class="stats-card p-3 d-flex align-items-center">
                    <div class="stats-icon-bg bg-light-{{ $color }} text-{{ $color }} me-3">
                        <i class="ti {{ $icon }}"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1 text-uppercase fw-semibold"
                            style="font-size: 0.75rem; letter-spacing: 0.5px;">{{ $label }}</h6>
                        <h3 class="mb-0 fw-bold">{{ $value }}</h3>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Controls & Actions Toolbar --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 d-flex flex-wrap align-items-center gap-2">
            <label for="collectionFilter" class="fw-semibold me-1">Collection</label>
            <select id="collectionFilter" class="form-select rounded-3 w-auto" style="max-width: 340px"
                onchange="location.href = '{{ route('cms.hadith-books.index') }}?collection_id=' + this.value">
                @if (!$selected)
                    <option value="">No books yet</option>
                @endif
                @foreach ($collections->groupBy(fn($collection) => $collection->type->label()) as $label => $group)
                    <optgroup label="{{ $label }}">
                        @foreach ($group as $collection)
                            <option value="{{ $collection->id }}" @selected($selectedCollectionId === $collection->id)>
                                {{ $collection->name }} ({{ $collection->books_count }})</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>

            <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
                <div class="search-box-custom">
                    <i class="ti ti-search"></i>
                    <input type="text" id="searchInput" class="form-control" placeholder="Search book name or number..."
                        aria-label="Search book name or number">
                </div>

                <button class="view-btn active" id="btn-grid-view" onclick="switchView('grid')" title="Grid View">
                    <i class="ti ti-layout-grid"></i>
                </button>
                <button class="view-btn" id="btn-table-view" onclick="switchView('table')" title="List View">
                    <i class="ti ti-list"></i>
                </button>

                @can('update hadith-book')
                    <button data-bs-toggle="modal" data-bs-target="#importModal" class="import-btn-gradient ms-2">
                        <i class="ti ti-cloud-download me-1"></i> Import Books
                    </button>
                @endcan
            </div>
        </div>
    </div>

    @if ($books->isEmpty())
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body text-center py-5">
                <h5 class="fw-bold">{{ $selected ? "{$selected->name} has no books yet" : 'No books yet' }}</h5>
                <p class="text-muted mb-0">
                    @if ($collections->isEmpty())
                        Books belong to a collection.
                        <a href="{{ route('cms.hadith-collections.index') }}">Import collections</a> first.
                    @else
                        Use <strong>Import Books</strong> to load the books of one collection, or of all of them.
                    @endif
                </p>
            </div>
        </div>
    @endif

    {{-- Grid View Container --}}
    <div id="grid-view-container" class="row g-4 mb-4">
        @foreach ($books as $book)
            <div class="col-xl-4 col-md-6 book-item" data-search="{{ mb_strtolower("{$book->number} {$book->name}") }}">
                <div class="book-card">
                    <div class="book-card-header d-flex align-items-center justify-content-between">
                        <span class="badge-abbr">Book {{ $book->number }}</span>

                        <div class="form-check form-switch custom-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch"
                                aria-label="Active: {{ $book->name }}" @checked($book->is_active)
                                @cannot('active hadith-book') disabled @endcannot
                                onchange="toggleBookActive('{{ route('cms.hadith-books.status', $book->id) }}')">
                        </div>
                    </div>

                    <div class="book-card-body">
                        <h5 class="fw-bold mb-3 text-dark">{{ $book->name }}</h5>

                        <div class="row text-center g-2 pt-2 border-top">
                            <div class="col-4 border-end">
                                <span class="text-muted d-block small mb-1">Hadith no.</span>
                                <span class="fw-bold text-dark fs-6">{{ $range($book) }}</span>
                            </div>
                            <div class="col-4 border-end">
                                <span class="text-muted d-block small mb-1">Hadiths</span>
                                <span class="fw-bold text-dark fs-6">{{ $count($book->hadith_count) }}</span>
                            </div>
                            <div class="col-4">
                                <span class="text-muted d-block small mb-1">Chapters</span>
                                <span class="fw-bold text-dark fs-6">{{ $count($book->chapter_count) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="book-card-footer d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex gap-1">
                            <a href="{{ route('cms.hadith-chapters.index', ['book_id' => $book->id]) }}"
                                class="btn btn-sm btn-primary rounded-3 fw-semibold">
                                <i class="ti ti-layout-list me-1"></i> Chapters
                            </a>
                            <a href="{{ route('cms.hadith-book-translations.index', [$book->id]) }}"
                                class="btn btn-sm btn-light-primary rounded-3 fw-semibold">
                                <i class="ti ti-language me-1"></i> Translations
                            </a>
                        </div>

                        @can('update hadith-book')
                            <button onclick="openEditModal({{ json_encode($book->only('id', 'name', 'priority')) }})"
                                class="btn btn-sm btn-outline-secondary rounded-3">
                                <i class="ti ti-edit me-1"></i> Edit
                            </button>
                        @endcan
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Table View Container --}}
    <div id="table-view-container" class="card border-0 shadow-sm rounded-4 mb-4 d-none">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Book</th>
                            <th>Name</th>
                            <th>Hadith no.</th>
                            <th>Hadiths</th>
                            <th>Chapters</th>
                            <th>Priority</th>
                            <th>Active</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($books as $book)
                            <tr class="book-item" data-search="{{ mb_strtolower("{$book->number} {$book->name}") }}">
                                <td class="ps-4">{{ $book->number }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $book->name }}</div>
                                    <small class="text-muted font-monospace">{{ $book->slug }}</small>
                                </td>
                                <td>{{ $range($book) }}</td>
                                <td>{{ $count($book->hadith_count) }}</td>
                                <td>{{ $count($book->chapter_count) }}</td>
                                <td>{{ $book->priority }}</td>
                                <td>
                                    <div class="form-check form-switch custom-switch mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch"
                                            aria-label="Active: {{ $book->name }}" @checked($book->is_active)
                                            @cannot('active hadith-book') disabled @endcannot
                                            onchange="toggleBookActive('{{ route('cms.hadith-books.status', $book->id) }}')">
                                    </div>
                                </td>
                                <td class="text-end pe-4 text-nowrap">
                                    <a href="{{ route('cms.hadith-chapters.index', ['book_id' => $book->id]) }}"
                                        class="btn btn-sm btn-primary me-1" title="Chapters">
                                        <i class="ti ti-layout-list"></i>
                                    </a>
                                    <a href="{{ route('cms.hadith-book-translations.index', [$book->id]) }}"
                                        class="btn btn-sm btn-light-primary me-1" title="Translations">
                                        <i class="ti ti-language"></i>
                                    </a>
                                    @can('update hadith-book')
                                        <button
                                            onclick="openEditModal({{ json_encode($book->only('id', 'name', 'priority')) }})"
                                            class="btn btn-sm btn-light-secondary" title="Edit">
                                            <i class="ti ti-edit"></i>
                                        </button>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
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
            $('#searchInput').on('input', function() {
                const query = this.value.toLowerCase().trim();
                $('.book-item').each(function() {
                    $(this).toggleClass('d-none', !String($(this).attr('data-search')).includes(query));
                });
            });

            // "Import books again" in the import log opens this page with the same choice.
            const params = new URLSearchParams(location.search);
            if (params.has('import')) {
                $('#import_type').val(params.get('import'));
                fillImportCollections();
                $('#import_collection').val(params.get('collection_id') || '');
                $('#importModal').modal('show');
            } else {
                fillImportCollections();
            }
        });

        function switchView(view) {
            const grid = view === 'grid';
            $('#grid-view-container').toggleClass('d-none', !grid);
            $('#table-view-container').toggleClass('d-none', grid);
            $('#btn-grid-view').toggleClass('active', grid);
            $('#btn-table-view').toggleClass('active', !grid);
        }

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

        function toggleBookActive(url) {
            $.ajax({
                url: url,
                type: 'PATCH',
                data: {
                    _token: csrfToken
                },
                success: function(response) {
                    toastr.success(response.message);
                    setTimeout(() => location.reload(), 1000);
                },
                error: function(xhr) {
                    toastr.error(ajaxError(xhr, 'Failed to update status.'));
                    setTimeout(() => location.reload(), 2000);
                }
            });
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
