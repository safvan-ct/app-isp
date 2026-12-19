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
            transform: translateY(-3px);
            box-shadow: 0 8px 22px rgba(0, 0, 0, 0.08);
        }

        .stats-icon-bg {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .chapter-card {
            border: 1px solid rgba(0, 0, 0, 0.06);
            border-radius: 16px;
            background: #ffffff;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
            transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .chapter-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
            border-color: rgba(99, 102, 241, 0.2);
        }

        .chapter-badge-num {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: #ffffff;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 8px;
            font-size: 0.8rem;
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
    <x-cms.page-header title="Hadith Chapters Management" :breadcrumb="[['label' => 'Dashboard', 'link' => route('cms.dashboard')], ['label' => 'Chapters']]" />

    @php
        // For the import dialog: {source: [{id, name, books: [{id, name}]}]}
        $importOptions = $books
            ->groupBy(fn($book) => $book->collection->type->value)
            ->map(fn($ofType) => $ofType->groupBy('hadith_collection_id')->values()->map(fn($ofCollection) => [
                'id' => $ofCollection[0]->collection->id,
                'name' => $ofCollection[0]->collection->name,
                'books' => $ofCollection->map(fn($book) => ['id' => $book->id, 'name' => "{$book->number}. {$book->name}"]),
            ]));
    @endphp

    {{-- Stats Cards Bar --}}
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="stats-card p-3 d-flex align-items-center">
                <div class="stats-icon-bg bg-light-primary text-primary me-3">
                    <i class="ti ti-layout-list"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1 text-uppercase fw-semibold" style="font-size: 0.75rem; letter-spacing: 0.5px;">
                        Total Chapters</h6>
                    <h3 class="mb-0 fw-bold" id="stat-total-chapters">{{ number_format($stats['total_chapters']) }}</h3>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="stats-card p-3 d-flex align-items-center">
                <div class="stats-icon-bg bg-light-success text-success me-3">
                    <i class="ti ti-notes"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1 text-uppercase fw-semibold"
                        style="font-size: 0.75rem; letter-spacing: 0.5px;">Total Hadiths</h6>
                    <h3 class="mb-0 fw-bold" id="stat-total-hadiths">{{ number_format($stats['total_hadiths']) }}</h3>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="stats-card p-3 d-flex align-items-center">
                <div class="stats-icon-bg bg-light-warning text-warning me-3">
                    <i class="ti ti-circle-check"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1 text-uppercase fw-semibold"
                        style="font-size: 0.75rem; letter-spacing: 0.5px;">Active Status</h6>
                    <h3 class="mb-0 fw-bold" id="stat-active-chapters">{{ $stats['active_chapters'] }} /
                        {{ $stats['total_chapters'] }}</h3>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="stats-card p-3 d-flex align-items-center">
                <div class="stats-icon-bg bg-light-info text-info me-3">
                    <i class="ti ti-book"></i>
                </div>
                <div>
                    <h6 class="text-muted mb-1 text-uppercase fw-semibold"
                        style="font-size: 0.75rem; letter-spacing: 0.5px;">Selected Book</h6>
                    <h6 class="mb-0 fw-bold text-dark text-truncate" style="max-width: 160px;" id="stat-book-name">
                        {{ $stats['selected_book'] ? $stats['selected_book']->displayName() : 'All Hadith Books' }}
                    </h6>
                </div>
            </div>
        </div>
    </div>

    {{-- Controls & Actions Toolbar --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

                {{-- Book Selection Dropdown --}}
                <div class="d-flex align-items-center gap-2">
                    <label for="bookSelectFilter"
                        class="form-label mb-0 fw-bold text-muted small text-uppercase">Book:</label>
                    <select class="form-select rounded-3 border-secondary border-opacity-25" id="bookSelectFilter"
                        style="min-width: 220px;" onchange="onBookFilterChange()">
                        <option value="">All Hadith Books</option>
                        @foreach ($books as $b)
                            <option value="{{ $b->id }}" {{ $selectedBookId == $b->id ? 'selected' : '' }}>
                                {{ $b->displayName() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Right Search & Actions --}}
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <div class="search-box-custom">
                        <i class="ti ti-search"></i>
                        <input type="text" id="searchInput" class="form-control"
                            placeholder="Search chapter title, #...">
                    </div>

                    <button class="view-btn active" id="btn-grid-view" onclick="switchView('grid')" title="Grid View">
                        <i class="ti ti-layout-grid"></i>
                    </button>
                    <button class="view-btn" id="btn-table-view" onclick="switchView('table')" title="List View">
                        <i class="ti ti-list"></i>
                    </button>

                    @can('update hadith-chapter')
                        <button data-bs-toggle="modal" data-bs-target="#importModal" class="import-btn-gradient ms-2">
                            <i class="ti ti-cloud-download me-1"></i> Import Chapters
                        </button>
                    @endcan

                    <button id="resetAllCountsBtn" onclick="resetCounts()"
                        class="btn btn-outline-warning rounded-3 fw-semibold ms-1"
                        title="Recalculate hadith counts for all chapters from DB">
                        <i class="ti ti-refresh me-1"></i> Reset Counts
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Grid View Container --}}
    <div id="grid-view-container" class="row g-4 mb-4">
        @forelse ($chapters as $chap)
            @php
                $arTrans = $chap->translations->firstWhere('lang', 'ar');
            @endphp
            <div class="col-xl-4 col-md-6 chapter-item"
                data-name="{{ Str::lower($chap->name . ' ' . $arTrans?->name) }}"
                data-num="{{ $chap->chapter_number }}" data-book="{{ $chap->hadith_book_id }}">

                <div class="chapter-card">
                    <div class="p-3 border-bottom d-flex align-items-center justify-content-between bg-light bg-opacity-50">
                        <div class="d-flex align-items-center gap-2">
                            <span class="chapter-badge-num">CH #{{ $chap->chapter_number }}</span>
                            <span
                                class="badge bg-light-primary text-primary fw-medium small">{{ $chap->book->displayName() }}</span>
                        </div>

                        <div class="form-check form-switch custom-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch"
                                {{ $chap->is_active ? 'checked' : '' }}
                                onchange="toggleChapterActive({{ $chap->id }}, '{{ route('cms.hadith-chapters.status', $chap->id) }}')">
                        </div>
                    </div>

                    <div class="p-3 flex-grow-1">
                        <h5 class="fw-bold mb-2 text-dark" dir="auto">{{ $chap->name }}</h5>

                        @if ($arTrans && $arTrans->name !== $chap->name)
                            <p class="text-secondary mb-1 font-arabic" dir="rtl">{{ $arTrans->name }}</p>
                        @endif

                        <div class="d-flex align-items-center gap-2 mt-3">
                            <span class="badge bg-light-info text-info rounded-pill">
                                <i class="ti ti-notes me-1"></i> {{ number_format($chap->hadith_count ?? 0) }} Hadiths
                            </span>
                            <span class="badge bg-light-secondary text-secondary rounded-pill font-monospace">
                                Sort: {{ $chap->sort }}
                            </span>
                        </div>
                    </div>

                    <div class="p-3 bg-light bg-opacity-20 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex gap-1">
                            <a href="{{ route('cms.hadith-verses.index', ['book_id' => $chap->hadith_book_id, 'chapter_id' => $chap->id]) }}"
                                class="btn btn-sm btn-primary rounded-3 fw-semibold">
                                <i class="ti ti-notes me-1"></i> Hadiths
                            </a>
                            <a href="{{ route('cms.hadith-chapter-translations.index', [$chap->id]) }}"
                                class="btn btn-sm btn-light-primary rounded-3 fw-semibold">
                                <i class="ti ti-language me-1"></i> Translations
                            </a>
                        </div>

                        <div class="d-flex gap-1">
                            <button onclick="resetCounts(null, {{ $chap->id }})"
                                class="btn btn-sm btn-outline-warning rounded-3"
                                title="Reset hadith count for this chapter">
                                <i class="ti ti-refresh"></i>
                            </button>
                            <button onclick="openEditModal({{ json_encode($chap) }})"
                                class="btn btn-sm btn-outline-secondary rounded-3">
                                <i class="ti ti-edit me-1"></i> Edit
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 text-center py-5">
                <i class="ti ti-folder-off text-muted display-3 d-block mb-3"></i>
                <h5 class="text-muted">No chapters found for this selection.</h5>
                <p class="text-muted small mb-3">
                    Use <strong>Import Chapters</strong> to load them. Only sunnah.com has chapters; hadithapi.com and
                    the JSON files have none.
                </p>
            </div>
        @endforelse
    </div>

    {{-- List View Container --}}
    <div id="table-view-container" class="card border-0 shadow-sm rounded-4 mb-4 d-none">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-4">Ch #</th>
                            <th>Book</th>
                            <th>Title</th>
                            <th>Arabic Title</th>
                            <th>Hadiths Count</th>
                            <th>Sort</th>
                            <th>Active</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="table-body">
                        @foreach ($chapters as $chap)
                            @php
                                $arTrans = $chap->translations->firstWhere('lang', 'ar');
                            @endphp
                            <tr class="chapter-item-row"
                                data-name="{{ Str::lower($chap->name . ' ' . $arTrans?->name) }}"
                                data-num="{{ $chap->chapter_number }}" data-book="{{ $chap->hadith_book_id }}">
                                <td class="ps-4 font-monospace fw-bold"><span
                                        class="chapter-badge-num">#{{ $chap->chapter_number }}</span></td>
                                <td><span
                                        class="badge bg-light-secondary text-secondary fw-semibold">{{ $chap->book?->name ?? 'N/A' }}</span>
                                </td>
                                <td class="text-wrap">
                                    <div class="fw-semibold text-dark" dir="auto">{{ $chap->name }}</div>
                                    <small class="text-muted font-monospace">{{ $chap->slug }}</small>
                                </td>
                                <td class="text-wrap">
                                    <div class="text-dark font-arabic" dir="rtl">{{ $arTrans?->name ?? '-' }}</div>
                                </td>
                                <td class="fw-semibold">{{ number_format($chap->hadith_count ?? 0) }}</td>
                                <td><span class="badge bg-light text-dark font-monospace">{{ $chap->sort }}</span></td>
                                <td>
                                    <div class="form-check form-switch custom-switch mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch"
                                            {{ $chap->is_active ? 'checked' : '' }}
                                            onchange="toggleChapterActive({{ $chap->id }}, '{{ route('cms.hadith-chapters.status', $chap->id) }}')">
                                    </div>
                                </td>
                                <td class="text-end pe-4">
                                    <a href="{{ route('cms.hadith-verses.index', ['book_id' => $chap->hadith_book_id, 'chapter_id' => $chap->id]) }}"
                                        class="btn btn-sm btn-primary me-1" title="Hadiths">
                                        <i class="ti ti-notes"></i>
                                    </a>
                                    <a href="{{ route('cms.hadith-chapter-translations.index', [$chap->id]) }}"
                                        class="btn btn-sm btn-light-primary me-1" title="Translations">
                                        <i class="ti ti-language"></i>
                                    </a>
                                    <button onclick="resetCounts(null, {{ $chap->id }})"
                                        class="btn btn-sm btn-outline-warning me-1" title="Reset Hadith Count">
                                        <i class="ti ti-refresh"></i>
                                    </button>
                                    <button onclick="openEditModal({{ json_encode($chap) }})"
                                        class="btn btn-sm btn-light-secondary" title="Edit">
                                        <i class="ti ti-edit"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Pagination Bar --}}
    @if ($chapters->hasPages())
        <div
            class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 bg-white p-3 rounded-4 shadow-sm border">
            <div class="text-muted small">
                Showing <span class="fw-semibold text-dark">{{ $chapters->firstItem() }}</span> to <span
                    class="fw-semibold text-dark">{{ $chapters->lastItem() }}</span> of <span
                    class="fw-semibold text-dark">{{ $chapters->total() }}</span> chapters
            </div>
            <div>
                {{ $chapters->links('pagination::bootstrap-5') }}
            </div>
        </div>
    @endif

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
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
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

    {{-- Modern Creative Edit Modal --}}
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
            if (params.has('import')) {
                $('#import_collection').val(params.get('collection_id') || '');
                fillImportBooks();
                $('#import_book').val(params.get('import_book') || '');
                $('#importModal').modal('show');
            }

            // Restore filter selection from localStorage if present
            if (!$("#bookSelectFilter").val() && localStorage.getItem("SelectedHadithBookId")) {
                $("#bookSelectFilter").val(localStorage.getItem("SelectedHadithBookId"));
            }

            // Live Search Filter
            $('#searchInput').on('keyup', function() {
                applySearchFilter();
            });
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
                    showChapters(book, response.warnings.length ? 4000 : 1500);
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
                    if (xhr.responseJSON.new_count || xhr.responseJSON.updated_count) showChapters(book, 5000);
                }
            });
        }

        function showChapters(book, delay) {
            const url = "{{ route('cms.hadith-chapters.index') }}";
            localStorage.setItem('SelectedHadithBookId', book);
            setTimeout(() => location.href = book ? url + '?book_id=' + book : url, delay);
        }

        function onBookFilterChange() {
            const val = $('#bookSelectFilter').val();
            localStorage.setItem("SelectedHadithBookId", val);
            window.location.href = "{{ route('cms.hadith-chapters.index') }}?book_id=" + val;
        }

        function switchView(view) {
            if (view === 'grid') {
                $('#grid-view-container').removeClass('d-none');
                $('#table-view-container').addClass('d-none');
                $('#btn-grid-view').addClass('active');
                $('#btn-table-view').removeClass('active');
            } else {
                $('#table-view-container').removeClass('d-none');
                $('#grid-view-container').addClass('d-none');
                $('#btn-table-view').addClass('active');
                $('#btn-grid-view').removeClass('active');
            }
        }

        function applySearchFilter() {
            const query = $('#searchInput').val().toLowerCase().trim();

            $('.chapter-item, .chapter-item-row').each(function() {
                const name = $(this).data('name') || '';
                const num = String($(this).data('num') || '');

                const matchesQuery = !query || name.includes(query) || num.includes(query);

                if (matchesQuery) {
                    $(this).removeClass('d-none');
                } else {
                    $(this).addClass('d-none');
                }
            });
        }

        function toggleChapterActive(id, url) {
            $.ajax({
                url: url,
                type: "PATCH",
                data: {
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    toastr.success(response.message || 'Status updated');
                },
                error: function(xhr) {
                    toastr.error('Failed to update status.');
                }
            });
        }

        function openEditModal(chap) {
            $('#edit_chapter_id').val(chap.id);
            $('#modal_chapter_number').val(chap.chapter_number);
            $('#modal_chapter_name').val(chap.name);
            $('#modal_slug').val(chap.slug);
            $('#modal_hadith_count').val(chap.hadith_count || 0);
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

        /**
         * resetCounts(bookId, chapterId)
         *  - bookId only   → reset all chapters of that book
         *  - chapterId only → reset a single chapter
         *  - neither       → reset ALL chapters globally
         */
        function resetCounts(bookId, chapterId) {
            let scope;
            if (chapterId) {
                scope = 'this chapter';
            } else if (bookId) {
                scope = 'all chapters of the selected book';
            } else {
                scope = 'ALL chapters';
            }

            if (!confirm(`Recalculate hadith counts for ${scope}? This reads real verse data from the database.`)) return;

            // Pick the correct spinner target
            let btn;
            if (chapterId) {
                btn = $(`button[onclick="resetCounts(null, ${chapterId})"]`).first();
            } else {
                btn = $('#resetAllCountsBtn');
            }

            const originalHtml = btn.html();
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Resetting...');

            $.ajax({
                url: "{{ route('cms.hadith-chapters.reset-counts') }}",
                type: 'POST',
                data: {
                    _token: "{{ csrf_token() }}",
                    chapter_id: chapterId || '',
                    book_id: bookId || ($('#bookSelectFilter').val() || ''),
                },
                success: function(r) {
                    btn.prop('disabled', false).html(originalHtml);
                    if (r.status) {
                        toastr.success(r.message);
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        toastr.error(r.message || 'Reset failed.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html(originalHtml);
                    const msg = xhr.responseJSON && xhr.responseJSON.message ?
                        xhr.responseJSON.message :
                        'Error resetting counts.';
                    toastr.error(msg);
                }
            });
        }
    </script>
@endpush
