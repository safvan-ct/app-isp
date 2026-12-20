{{--
    Dialog for the titles of a course, chapter or lesson, one per language, and its web address.
    More fields go into the slot, as normal inputs with a name.

    Open it with openTitles({heading, url, method, titles, slug, fields}); "fields" holds the values of the other inputs,
    and anything in it without an input is sent as it is.
--}}
@props(['languages'])

<div class="modal fade" id="titlesModal" tabindex="-1" aria-labelledby="titlesHeading" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="titlesForm" class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header border-0 pb-0 pt-4 px-4">
                <h4 class="modal-title fw-bold text-dark" id="titlesHeading"></h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                @foreach ($languages as $lang)
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="title_{{ $lang }}">{{ config("app.languages.{$lang}") }} title</label>
                        <input type="text" class="form-control" id="title_{{ $lang }}" data-title="{{ $lang }}" maxlength="191"
                            lang="{{ $lang }}" dir="auto" @required($lang === 'en')>
                    </div>
                @endforeach

                {{ $slot }}

                <div>
                    <label class="form-label fw-semibold" for="titles_slug">Web address</label>
                    <input type="text" class="form-control" id="titles_slug" maxlength="191" placeholder="Made from the English title">
                </div>
            </div>

            <div class="modal-footer border-0 pt-0 pb-4 px-4">
                <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary rounded-3 px-4">Save</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script>
        let titlesTarget = {};

        function openTitles({ heading, url, method = 'POST', titles = {}, slug = '', fields = {} }) {
            const form = document.getElementById('titlesForm');
            titlesTarget = { url, method, fields };
            form.reset();

            $('#titlesHeading').text(heading);
            $('#titles_slug').val(slug);
            $('[data-title]', form).each((_, input) => (input.value = titles[input.dataset.title] || ''));
            $('[name]', form).each((_, input) => {
                if (!(input.name in fields)) return;
                input.type === 'checkbox' ? (input.checked = Boolean(fields[input.name])) : $(input).val(fields[input.name]);
            });

            bootstrap.Modal.getOrCreateInstance('#titlesModal').show();
        }

        $('#titlesForm').on('submit', function(event) {
            event.preventDefault();

            const data = { ...titlesTarget.fields, slug: $('#titles_slug').val(), titles: {} };
            $('[data-title]', this).each((_, input) => (data.titles[input.dataset.title] = input.value.trim()));
            $('[name]', this).each((_, input) => (data[input.name] = input.type === 'checkbox' ? input.checked : input.value));

            saveChange(titlesTarget.url, titlesTarget.method, data);
        });
    </script>
@endpush
