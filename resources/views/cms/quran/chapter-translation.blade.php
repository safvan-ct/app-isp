@extends('layouts.cms')

@section('title', 'Chapter Translations')

@section('content')
    <x-cms.page-header title="Translations" :breadcrumb="[
        ['label' => 'Dashboard', 'link' => route('cms.dashboard')],
        ['label' => 'Chapters', 'link' => route('cms.quran-chapters.index')],
        ['label' => $chapter->name],
    ]" />

    <div class="row">
        <div class="col-sm-12">
            <div class="card">
                <div class="card-body">
                    <x-cms.alert type="success" />
                    <x-cms.alert type="error" />

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @php
                        $url = $translation?->id
                            ? route('cms.quran-chapter-translations.update', $translation->id)
                            : route('cms.quran-chapter-translations.store');

                        $method = $translation?->id ? 'PUT' : 'POST';
                    @endphp

                    <form class="row g-3 needs-validation" novalidate action="{{ $url }}" method="POST">
                        @csrf
                        @method($method)

                        <input type="hidden" name="id" value="{{ $translation?->id }}">
                        <input type="hidden" name="quran_chapter_id" value="{{ $chapter->id }}">

                        <div class="col-md-4">
                            <label for="lang" class="form-label">Select language</label>
                            <select class="form-select @error('lang') is-invalid @enderror" required
                                aria-label="select language" name="lang" required>
                                <option value="">Select language</option>

                                @foreach (config('app.languages') as $key => $lang)
                                    @continue($key == 'ar')

                                    <option value="{{ $key }}"
                                        {{ old('lang', $translation?->lang) == $key ? 'selected' : '' }}>
                                        {{ $lang }}
                                    </option>
                                @endforeach
                            </select>

                            <div class="invalid-feedback">
                                @error('lang')
                                    {{ $message }}
                                @else
                                    {{ 'This field is required.' }}
                                @enderror
                            </div>

                            <div class="valid-feedback">
                                Looks good!
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label for="name" class="form-label">Chapter name</label>
                            <input type="text" class="form-control  @error('name') is-invalid @enderror" name="name"
                                value="{{ old('name', $translation?->name) }}" placeholder="Name" required>

                            <div class="invalid-feedback">
                                @error('name')
                                    {{ $message }}
                                @else
                                    {{ 'This field is required.' }}
                                @enderror
                            </div>

                            <div class="valid-feedback">
                                Looks good!
                            </div>
                        </div>

                        <div class="col-md-4">
                            <label for="name_tr" class="form-label">Name Translation</label>
                            <input type="text" class="form-control  @error('name_tr') is-invalid @enderror"
                                name="name_tr" value="{{ old('name_tr', $translation?->name_tr) }}"
                                placeholder="Name Translation" required>

                            <div class="invalid-feedback">
                                @error('name_tr')
                                    {{ $message }}
                                @else
                                    {{ 'This field is required.' }}
                                @enderror
                            </div>

                            <div class="valid-feedback">
                                Looks good!
                            </div>
                        </div>

                        <div class="col-12 text-end">
                            <button class="btn btn-primary" type="submit">SAVE</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    @can('store quran-chapter-translation')
                        <a href="{{ route('cms.quran-chapter-translations.index', [$chapter->id]) }}"
                            class="btn btn-primary btn-sm ms-1" id="createBtn">
                            Create
                        </a>
                    @endcan

                    <x-cms.table :headers="['#', 'Language', 'Name', 'Translation', 'Status', 'Actions']"></x-cms.table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Bootstrap 5 form validation
        (function() {
            'use strict';

            // Fetch all forms with class 'needs-validation'
            var forms = document.querySelectorAll('.needs-validation');

            // Loop over them and prevent submission if invalid
            Array.prototype.slice.call(forms).forEach(function(form) {
                form.addEventListener('submit', function(event) {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }

                    // Add Bootstrap validation classes
                    form.classList.add('was-validated');
                }, false);
            });
        })();
    </script>

    <script>
        $(document).ready(function() {
            $('#dataTable').DataTable({
                pageLength: 10,
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('cms.quran-chapter-translations.dataTable') }}",
                    data: {
                        chapter_id: "{{ $chapter->id }}"
                    }
                },
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'DT_RowIndex',
                        orderable: false,
                        searchable: false,
                        render: function(data, type, row, meta) {
                            return meta.row + meta.settings._iDisplayStart + 1;
                        }
                    },
                    {
                        data: 'lang',
                        name: 'lang'
                    },
                    {
                        data: 'name',
                        name: 'name'
                    },
                    {
                        data: 'name_tr',
                        name: 'name_tr'
                    },
                    {
                        data: 'is_active',
                        name: 'is_active',
                        orderable: false,
                        searchable: false,
                        render: function(data, type, row, meta) {
                            let label = data ? 'Active' : 'Inactive';
                            let text = data ? 'text-success' : 'text-danger';
                            let url =
                                "{{ route('cms.quran-chapter-translations.status', ':id') }}"
                                .replace(':id', row.id);

                            return `<button onclick="toggleActive('${url}')" class="${text} btn btn-link">${label}</button>`;
                        }
                    },
                    {
                        data: null,
                        name: 'actions',
                        orderable: false,
                        searchable: false,
                        render: function(data, type, row, meta) {
                            const url =
                                "{{ route('cms.quran-chapter-translations.index', [$chapter->id, ':id']) }}"
                                .replace(':id', row.id);
                            return `<a href="${url}" class="btn btn-link">Edit</button>`;
                        }
                    },
                ],
                columnDefs: [{
                    targets: '_all',
                    className: 'text-center'
                }]
            });
        })
    </script>
@endpush
