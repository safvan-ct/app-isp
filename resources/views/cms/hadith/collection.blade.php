@extends('layouts.cms')

@push('styles')
    <style>
        .stats-card {
            border: none;
            border-radius: 16px;
            background: #ffffff;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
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

        .collection-card {
            border: 1px solid rgba(0, 0, 0, 0.06);
            border-radius: 16px;
            background: #ffffff;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.03);
            transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .collection-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.08);
            border-color: rgba(99, 102, 241, 0.2);
        }

        .collection-card-header {
            padding: 1.25rem 1.25rem 0.75rem;
            border-bottom: 1px dashed #f0f0f0;
        }

        .collection-card-body {
            padding: 1.25rem;
            flex: 1;
        }

        .collection-card-footer {
            padding: 1rem 1.25rem;
            background: #fafafa;
            border-top: 1px solid #f3f4f6;
            border-radius: 0 0 16px 16px;
        }

        .custom-switch .form-check-input {
            width: 2.75em;
            height: 1.4em;
            cursor: pointer;
        }
    </style>
@endpush

@section('content')
    <x-cms.page-header title="Hadith Collections" :breadcrumb="[['label' => 'Dashboard', 'link' => route('cms.dashboard')], ['label' => 'Hadith Collections']]" />

    @php
        $stats = [
            ['Total Collections', 'ti-folders', 'primary', number_format($collections->count())],
            ['Total Books', 'ti-book', 'info', number_format($collections->sum('books_count'))],
            ['Total Hadiths', 'ti-notes', 'success', number_format($collections->sum('books_sum_hadith_count'))],
            ['Active Status', 'ti-circle-check', 'warning', $collections->where('is_active', true)->count() . ' / ' . $collections->count()],
        ];
    @endphp

    {{-- Stats Cards Bar --}}
    <div class="row g-3 mb-4">
        @foreach ($stats as [$label, $icon, $color, $value])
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

    {{-- Actions Toolbar --}}
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <p class="text-muted mb-0">Collections group the hadith books. Open one to see its books.</p>

            <div class="d-flex align-items-center gap-2 ms-auto">
                @can('update hadith-collection')
                    <button id="importCollectionsBtn" onclick="importCollections()"
                        class="btn btn-outline-primary rounded-3 fw-semibold">
                        <i class="ti ti-cloud-download me-1"></i> Import Collections
                    </button>
                @endcan

                @can('store hadith-collection')
                    <button onclick="openCollectionModal()" class="btn btn-primary rounded-3 fw-semibold">
                        <i class="ti ti-plus me-1"></i> Add Collection
                    </button>
                @endcan
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        @forelse ($collections as $collection)
            <div class="col-xl-4 col-md-6">
                <div class="collection-card">
                    <div class="collection-card-header d-flex align-items-center justify-content-between">
                        <span class="badge bg-light-secondary text-secondary font-monospace">{{ $collection->slug }}</span>

                        <div class="form-check form-switch custom-switch mb-0" title="Show in the API list">
                            <input class="form-check-input" type="checkbox" role="switch"
                                aria-label="Active: {{ $collection->name }}" @checked($collection->is_active)
                                @cannot('active hadith-collection') disabled @endcannot
                                onchange="toggleCollection(this, '{{ route('cms.hadith-collections.status', $collection->id) }}')">
                        </div>
                    </div>

                    <div class="collection-card-body">
                        <h5 class="fw-bold mb-3 text-dark">{{ $collection->name }}</h5>

                        <div class="row text-center g-2 pt-2 border-top">
                            <div class="col-4 border-end">
                                <span class="text-muted d-block small mb-1">Books</span>
                                <span class="fw-bold text-dark fs-6">{{ number_format($collection->books_count) }}</span>
                            </div>
                            <div class="col-4 border-end">
                                <span class="text-muted d-block small mb-1">Chapters</span>
                                <span
                                    class="fw-bold text-dark fs-6">{{ number_format($collection->books_sum_chapter_count ?? 0) }}</span>
                            </div>
                            <div class="col-4">
                                <span class="text-muted d-block small mb-1">Hadiths</span>
                                <span
                                    class="fw-bold text-dark fs-6">{{ number_format($collection->books_sum_hadith_count ?? 0) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="collection-card-footer d-flex flex-wrap align-items-center justify-content-between gap-2">
                        @can('view hadith-books')
                            <a href="{{ route('cms.hadith-books.index', ['collection_id' => $collection->id]) }}"
                                class="btn btn-sm btn-primary rounded-3 fw-semibold">
                                <i class="ti ti-book me-1"></i> View Books
                            </a>
                        @endcan

                        <div class="d-flex gap-1">
                            @can('view hadith-collection-translations')
                                <a href="{{ route('cms.hadith-collection-translations.index', [$collection->id]) }}"
                                    class="btn btn-sm btn-light-primary rounded-3 fw-semibold">
                                    <i class="ti ti-language me-1"></i> Translations
                                </a>
                            @endcan

                            @can('update hadith-collection')
                                <button
                                    onclick="openCollectionModal({{ json_encode($collection->only('id', 'name', 'slug', 'priority')) }})"
                                    class="btn btn-sm btn-outline-secondary rounded-3">
                                    <i class="ti ti-edit me-1"></i> Edit
                                </button>
                            @endcan
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 text-center py-5">
                <i class="ti ti-folders text-muted display-3 d-block mb-3"></i>
                <h5 class="text-muted">No collections yet.</h5>
                <p class="text-muted small mb-0">Click "Import Collections" to add them.</p>
            </div>
        @endforelse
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
                                placeholder="e.g. Kutub al-Sittah" required>
                        </div>

                        <div class="col-md-8">
                            <label for="collection_slug" class="form-label fw-semibold">Slug <span
                                    class="text-danger">*</span></label>
                            <input type="text" id="collection_slug" class="form-control rounded-3" maxlength="191"
                                placeholder="e.g. kutub-al-sittah" required>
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
            $('#collection_priority').val(collection ? collection.priority : '');
            $('#collectionModal').modal('show');
        }

        function saveCollection() {
            const id = $('#collection_id').val();
            const priority = $('#collection_priority').val();
            const data = {
                _token: csrfToken,
                name: $('#collection_name').val().trim()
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

        function toggleCollection(input, url) {
            $.ajax({
                url: url,
                type: 'PATCH',
                data: {
                    _token: csrfToken
                },
                success: function(response) {
                    toastr.success(response.message);
                    reloadSoon();
                },
                error: function(xhr) {
                    input.checked = !input.checked;
                    toastr.error(ajaxError(xhr, 'Failed to update status.'));
                }
            });
        }

        function importCollections() {
            if (!confirm('Import or update the hadith collections? Books that already have a collection are not moved.')) {
                return;
            }

            const btn = $('#importCollectionsBtn');
            const originalHtml = btn.html();
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Importing...');

            $.ajax({
                url: "{{ route('cms.hadith-collections.import') }}",
                type: 'POST',
                data: {
                    _token: csrfToken
                },
                success: function(response) {
                    toastr.success(response.message);
                    response.warnings.forEach(w => toastr.warning(w));
                    reloadSoon(response.warnings.length ? 5000 : 1000);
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
