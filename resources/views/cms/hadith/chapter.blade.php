@extends('layouts.cms')

@php
    $selectedBook = $books->firstWhere('id', $filters['book_id']);
    $selectedCollection = $books->firstWhere('hadith_collection_id', $filters['collection_id'])?->collection;
    // No column of dashes as long as hadiths are not imported.
    $hasHadiths = $stats['total_hadiths'] > 0;
    $cards = [
        ['Chapters', $stats['total_chapters']],
        ['Books with chapters', $stats['books']],
        ['Without an English title', $stats['without_english']],
        ['Visible to visitors', $stats['active_chapters'], ['url' => route('cms.hadith-chapters.index', array_filter(['status' => 'active', 'per_page' => $chapters->perPage()] + $filters)), 'visible' => true]],
    ];
@endphp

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
                        <x-cms.hadith-book-filter :books="$books" :collection="$selectedCollection" :book="$selectedBook" />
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

    <x-cms.hadith-import what="Chapters" :url="route('cms.hadith-chapters.import')" :list="route('cms.hadith-chapters.index')" :books="$books"
        :types="$types" :collection="$selectedCollection" :book="$selectedBook">
        Chapters are saved for every book that has them. Chapters that are already here get the latest names; their sort
        order and active switch stay as they are. All collections can take many minutes: follow the progress in
    </x-cms.hadith-import>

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
