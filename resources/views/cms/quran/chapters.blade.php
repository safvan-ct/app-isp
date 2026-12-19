@extends('layouts.cms')

@php
    $importsPage = auth()->user()->can('view import-logs') ? route('cms.import-logs.index') : route('cms.quran-verses.index');
    $cards = [
        ['Chapters', $stats['total']],
        ['Verses', $stats['verses']],
        ['Chapters with missing verses', $stats['incomplete']],
        ['Visible to visitors', $stats['active'], ['url' => route('cms.quran-chapters.index', array_filter(['status' => 'active', 'per_page' => $chapters->perPage()] + $filters)), 'visible' => true]],
    ];
    $confirm = $stats['total'] ? 'Import the chapters again? Arabic and English names that were edited here are replaced.' : '';
@endphp

@section('content')
    <div class="list-page">
        <x-cms.list-head title="Quran Chapters" :stats="$cards">
            <x-slot:actions>
                @can('update quran-chapter')
                    <button class="btn btn-primary" data-import="{{ route('cms.quran-chapters.import') }}"
                        data-after="{{ route('cms.quran-chapters.index') }}" data-confirm="{{ $confirm }}"
                        onclick="runImport(this)">Import chapters</button>
                @endcan
            </x-slot:actions>
        </x-cms.list-head>

        <x-cms.list :is-empty="$chapters->isEmpty()" :pages="$chapters" form="chapterFilters">
            @if ($chapters->isNotEmpty() || array_filter($filters))
                <x-slot:filters>
                    <form method="GET" action="{{ route('cms.quran-chapters.index') }}" class="list-filters" id="chapterFilters">
                        <select class="form-select" name="revelation" aria-label="Revelation" onchange="this.form.submit()">
                            <option value="">Meccan and Medinan</option>
                            @foreach (['Meccan', 'Medinan'] as $revelation)
                                <option value="{{ $revelation }}" @selected($filters['revelation'] === $revelation)>Only {{ $revelation }}</option>
                            @endforeach
                        </select>
                        <select class="form-select" name="status" aria-label="Visibility" onchange="this.form.submit()">
                            <option value="">Visible and hidden</option>
                            <option value="active" @selected($filters['status'] === 'active')>Only visible</option>
                            <option value="inactive" @selected($filters['status'] === 'inactive')>Only hidden</option>
                        </select>
                        <input type="search" class="form-control" name="search" value="{{ $filters['search'] }}"
                            placeholder="Search name or number" aria-label="Search name or number">
                        <button class="btn btn-outline-primary">Search</button>
                        @if (array_filter($filters))
                            <a class="px-2" href="{{ route('cms.quran-chapters.index', ['per_page' => $chapters->perPage()]) }}">Clear filters</a>
                        @endif
                    </form>
                </x-slot:filters>
            @endif

            <x-slot:head>
                <th>No.</th>
                <th>Chapter</th>
                <th>Revelation</th>
                <th class="num">Verses</th>
                <th class="step">Next step</th>
                <th class="switch">Visible</th>
                <th><span class="visually-hidden">More</span></th>
            </x-slot:head>

            <x-slot:empty>
                @if (array_filter($filters))
                    <p class="mb-0">No chapter matches these filters.</p>
                @else
                    <h5 class="fw-bold">No chapters yet</h5>
                    <p class="mb-0">Use <strong>Import chapters</strong> to load all 114 chapters.</p>
                @endif
            </x-slot:empty>

            @foreach ($chapters as $chapter)
                @php
                    $english = $chapter->translations->firstWhere('lang', 'en');
                    $title = $english?->name ?? $chapter->name;
                    $isComplete = $chapter->verses_count >= $chapter->no_of_verses;
                    $count = "{$chapter->verses_count} of {$chapter->no_of_verses}";
                @endphp
                <tr>
                    <td>{{ $chapter->id }}</td>
                    <td class="main">
                        <div class="row-titles">
                            <a class="row-title {{ $english ? '' : 'row-arabic' }}"
                                href="{{ route('cms.quran-verses.index', ['chapter_id' => $chapter->id]) }}"><bdi>{{ $title }}</bdi></a>
                            @if ($english)
                                <div class="row-arabic" dir="rtl" lang="ar">{{ $chapter->name }}</div>
                            @endif
                        </div>
                        <div class="row-meta">
                            {{ $english?->name_tr }}
                            <div class="d-md-none">Chapter {{ $chapter->id }}, {{ $chapter->revelation }}, {{ $count }} verses</div>
                        </div>
                    </td>
                    <td>{{ $chapter->revelation }}</td>
                    <td class="num">{{ $count }}</td>
                    <td class="step">
                        @if ($isComplete)
                            <span class="text-success"><i class="ti ti-check"></i> Done</span>
                        @else
                            @can('update quran-verse')
                                <button type="button" class="btn btn-sm btn-outline-primary" data-import="{{ route('cms.quran-verses.import') }}"
                                    data-choice="{{ json_encode(['chapter_id' => $chapter->id]) }}" data-after="{{ $importsPage }}"
                                    onclick="runImport(this)">Import verses</button>
                            @else
                                Verses missing
                            @endcan
                        @endif
                    </td>
                    <td class="switch">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" aria-label="Visible: {{ $title }}"
                                @checked($chapter->is_active) @cannot('active quran-chapter') disabled @endcannot
                                onchange="toggleRow(this, '{{ route('cms.quran-chapters.status', $chapter->id) }}', '{{ csrf_token() }}')">
                        </div>
                    </td>
                    <td class="menu">
                        @canany(['view quran-chapter-translations', 'update quran-chapter'])
                            <x-cms.row-menu :label="$title">
                                @can('view quran-chapter-translations')
                                    <li><a class="dropdown-item"
                                            href="{{ route('cms.quran-chapter-translations.index', [$chapter->id]) }}">Translations</a></li>
                                @endcan
                                @can('update quran-chapter')
                                    <li><button type="button" class="dropdown-item"
                                            onclick="openEditModal({{ json_encode($chapter->only('id', 'name')) }})">Edit Arabic name</button></li>
                                @endcan
                            </x-cms.row-menu>
                        @endcanany
                    </td>
                </tr>
            @endforeach
        </x-cms.list>
    </div>

    {{-- Edit --}}
    <div class="modal fade" id="editChapterModal" tabindex="-1" aria-labelledby="editChapterTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content border-0 shadow-lg rounded-4" onsubmit="submitEdit(); return false;">
                <div class="modal-header border-0 pt-4 pb-0 px-4">
                    <h4 class="modal-title fw-bold text-dark" id="editChapterTitle">Edit Arabic name</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" id="edit_chapter_id">
                    <label for="edit_name" class="form-label fw-semibold">Name</label>
                    <input type="text" id="edit_name" class="form-control rounded-3" dir="rtl" maxlength="191" required>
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
        function openEditModal(chapter) {
            $('#edit_chapter_id').val(chapter.id);
            $('#edit_name').val(chapter.name);
            $('#editChapterModal').modal('show');
        }

        function submitEdit() {
            $.ajax({
                url: "{{ route('cms.quran-chapters.update', ':id') }}".replace(':id', $('#edit_chapter_id').val()),
                type: 'PUT',
                data: {
                    _token: "{{ csrf_token() }}",
                    name: $('#edit_name').val()
                },
                success: function(response) {
                    $('#editChapterModal').modal('hide');
                    toastr.success(response.message);
                    setTimeout(() => location.reload(), 800);
                },
                error: function(xhr) {
                    toastr.error(ajaxError(xhr, 'Failed to update chapter.'));
                }
            });
        }
    </script>
@endpush
