{{--
    Left column (4 of 12) of the hadith translation screens: the translations that exist. The form stands right of it (col-lg-8).

    route: name without the action, such as "cms.hadith-verse-translations". parent: id of the translated record.
    current: id of the translation that is open in the form.
--}}
@props(['translations', 'route', 'parent', 'current' => null])

@once
    @push('styles')
        <style>
            .translation-item {
                padding: 1rem;
                border: 1px solid var(--desert-dune);
                border-radius: 12px;
                overflow-wrap: anywhere;
            }

            .translation-item+.translation-item {
                margin-top: 0.75rem;
            }

            .translation-item.is-current {
                border-color: var(--bs-primary);
                background: rgba(var(--bs-primary-rgb), 0.04);
            }

            .translation-item .form-check-input {
                width: 2.5em;
                height: 1.3em;
                margin-top: 0;
                cursor: pointer;
            }

            .translation-item .item-text {
                display: -webkit-box;
                -webkit-line-clamp: 3;
                -webkit-box-orient: vertical;
                overflow: hidden;
            }

            .badge-lang {
                padding: 4px 12px;
                border-radius: 8px;
                font-weight: 600;
                font-size: 0.8rem;
                background: #F0EBE2;
                color: #5A5146;
            }

            .badge-lang-en {
                background: #F8ECE6;
                color: #8C472A;
            }

            .badge-lang-ar {
                background: #FBF0D9;
                color: #7A5518;
            }

            .badge-lang-ml {
                background: #E3F0E4;
                color: #256628;
            }
        </style>
    @endpush
@endonce

<div class="col-lg-4">
    <div class="form-card p-4">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-3 pb-3 border-bottom">
            <h5 class="fw-bold text-dark mb-0">Translations</h5>
            <span class="text-muted fw-semibold">{{ $translations->count() }}</span>
        </div>

        @forelse ($translations as $item)
            @php
                $language = config("app.languages.{$item->lang}", strtoupper($item->lang));
                $heading = $item->heading ?: $item->name;
                $text = $item->text ?: $item->description;
            @endphp

            <div class="translation-item {{ $current == $item->id ? 'is-current' : '' }}">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <span class="badge-lang badge-lang-{{ $item->lang }}">{{ $language }}</span>

                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                        <div class="form-check form-switch mb-0 d-flex align-items-center" title="Visible to visitors">
                            <input class="form-check-input" type="checkbox" role="switch" aria-label="{{ $language }} visible to visitors"
                                @checked($item->is_active) onchange="toggleActive('{{ route("{$route}.status", $item->id) }}')">
                        </div>
                        <a href="{{ route("{$route}.index", [$parent, $item->id]) }}"
                            class="btn btn-sm {{ $current == $item->id ? 'btn-primary' : 'btn-light-secondary' }} rounded-3">
                            <i class="ti ti-edit me-1"></i> Edit
                        </a>
                    </div>
                </div>

                @if ($heading)
                    <h6 class="fw-bold text-dark mb-1" dir="auto">{{ Str::limit($heading, 100) }}</h6>
                @endif
                @if ($item->name_romanized)
                    <p class="text-muted small mb-1">{{ $item->name_romanized }}</p>
                @endif
                @if ($item->narrator)
                    <p class="text-muted small fw-semibold mb-1" dir="auto">{{ $item->narrator }}</p>
                @endif
                @if ($text)
                    <p class="text-muted small mb-0 item-text" dir="auto">{{ $text }}</p>
                @endif
                @if ($item->status_romanized)
                    <span class="badge bg-light text-secondary mt-2">{{ $item->status_romanized }}</span>
                @endif
            </div>
        @empty
            <p class="text-muted text-center py-4 mb-0">No translations yet.</p>
        @endforelse
    </div>
</div>
