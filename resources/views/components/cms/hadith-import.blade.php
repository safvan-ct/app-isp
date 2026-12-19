{{--
    Dialog #importModal: import chapters or hadiths of a source, optionally of one collection or one book.

    what: "Chapters" or "Hadiths". url: the import endpoint. list: the screen that shows the result.
    books: HadithBookInterface::getOptions(). collection and book are chosen already. The slot is the note below the fields.
    ?import=sunnah&import_book=5 in the address opens the dialog.
--}}
@props(['what', 'url', 'list', 'books', 'types', 'collection' => null, 'book' => null])

@php
    // {source: [{id, name, books: [{id, name}]}]}. Built here because @json() breaks on commas.
    $importOptions = $books
        ->groupBy(fn($option) => $option->collection->type->value)
        ->map(fn($ofType) => $ofType->groupBy('hadith_collection_id')->values()->map(fn($ofCollection) => [
            'id' => $ofCollection[0]->collection->id,
            'name' => $ofCollection[0]->collection->name,
            'books' => $ofCollection->map(fn($option) => ['id' => $option->id, 'name' => "{$option->number}. {$option->name}"]),
        ]));
@endphp

<div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h4 class="modal-title fw-bold text-dark" id="importModalTitle">Import {{ $what }}</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label for="import_type" class="form-label fw-semibold">1. Source</label>
                    <select id="import_type" class="form-select rounded-3" onchange="fillImportCollections()">
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected($collection?->type === $type)>{{ $type->label() }}</option>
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
                        {{ $slot }}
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
                <button type="button" id="importSubmitBtn" onclick="startImport()"
                    class="btn btn-primary rounded-3 px-4">Import</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
    <script>
        const importOptions = @json($importOptions);

        $(document).ready(function() {
            const params = new URLSearchParams(location.search);
            if (params.has('import')) $('#import_type').val(params.get('import'));
            fillImportCollections();
            // The collection and book you are looking at are the likely choice.
            $('#import_collection').val("{{ $collection?->id }}");
            fillImportBooks();
            $('#import_book').val(params.get('import_book') || "{{ $book?->id }}");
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

        function startImport() {
            const btn = $('#importSubmitBtn');
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Importing...');

            $.ajax({
                url: "{{ $url }}",
                type: 'POST',
                data: {
                    _token: "{{ csrf_token() }}",
                    type: $('#import_type').val(),
                    collection_id: $('#import_collection').val(),
                    book_id: $('#import_book').val()
                },
                success: function(response) {
                    $('#importModal').modal('hide');
                    const saved = response.new_count || response.updated_count;
                    toastr[saved ? 'success' : 'info'](response.message);
                    if (saved) response.warnings.slice(0, 3).forEach(w => toastr.warning(w));
                    showImported(response.warnings.length ? 4000 : 1500);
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
                    if (xhr.responseJSON.new_count || xhr.responseJSON.updated_count) showImported(5000);
                }
            });
        }

        // The list of what was just imported.
        function showImported(delay) {
            const filters = new URLSearchParams({
                collection_id: $('#import_collection').val(),
                book_id: $('#import_book').val() || ''
            });
            setTimeout(() => location.href = "{{ $list }}?" + filters, delay);
        }
    </script>
@endpush
