{{--
    Collection and book fields for a filter form that is sent to the server (chapters and hadiths).

    books: HadithBookInterface::getOptions(). Choosing another collection clears the fields that depend on it.
--}}
@props(['books', 'collection' => null, 'book' => null])

@php
    $byCollection = $books->groupBy('hadith_collection_id');
@endphp

<select class="form-select" name="collection_id" aria-label="Collection" style="max-width: 240px"
    onchange="$('#filter_book, #filter_chapter').val(''); this.form.submit()">
    <option value="">All collections</option>
    @foreach ($byCollection->groupBy(fn($ofCollection) => $ofCollection->first()->collection->type->label()) as $label => $group)
        <optgroup label="{{ $label }}">
            @foreach ($group as $ofCollection)
                <option value="{{ $ofCollection->first()->collection->id }}" @selected($collection?->id === $ofCollection->first()->collection->id)>
                    {{ $ofCollection->first()->collection->name }}</option>
            @endforeach
        </optgroup>
    @endforeach
</select>
@if ($collection)
    <select class="form-select" name="book_id" id="filter_book" aria-label="Book" style="max-width: 240px"
        onchange="$('#filter_chapter').val(''); this.form.submit()">
        <option value="">All books</option>
        @foreach ($byCollection->get($collection->id) as $option)
            <option value="{{ $option->id }}" @selected($book?->id === $option->id)>
                {{ $option->number }}. {{ $option->name }}</option>
        @endforeach
    </select>
@endif
