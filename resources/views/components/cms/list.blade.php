{{--
    A list with one row per item. Slots: filters, head (the <th> cells), the rows, empty (shown instead of the table).

    pages: the paginator when the server pages the list, with form = id of its filter form. Without it the browser pages
    the rows (<tr data-row>), see filterRows() in public/cms/js/custom.js.

    :pager="false" is for a short list that always shows all its rows.

    Cells: "main" (name), "num" (numbers), "step" (next step), "switch", "menu". On a phone a row becomes a block:
    only main, step, switch and menu stay, so repeat what matters in a .row-meta line inside main.
--}}
@props(['isEmpty' => false, 'pages' => null, 'form' => null, 'pager' => true])

@once
    @push('styles')
        <style>
            .cms-list {
                scroll-margin-top: calc(var(--cms-header) + 15px);
                background: #fff;
                border: 1px solid var(--desert-dune);
                border-radius: 10px;
                margin-bottom: 1.5rem;
            }

            .cms-list>.list-filters,
            .cms-list>.list-pages {
                padding: 0.85rem 1.25rem;
            }
            .cms-list .list-filters {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 0.5rem;
                margin: 0;
            }

            .cms-list .list-filters .form-control,
            .cms-list .list-filters .form-select {
                width: auto;
                max-width: 100%;
                padding-top: 0.5rem;
                padding-bottom: 0.5rem;
            }

            .cms-list .btn {
                border-radius: 6px;
            }

            .cms-list .list-filters [type=search] {
                min-width: 220px;
            }

            .cms-list table {
                width: 100%;
                margin: 0;
            }

            .cms-list th {
                padding: 0.6rem 0.75rem;
                font-size: 0.8rem;
                font-weight: 600;
                color: var(--desert-muted);
                background: var(--desert-sand-soft);
                white-space: nowrap;
            }

            .cms-list td {
                padding: 0.7rem 0.75rem;
                border-top: 1px solid var(--desert-line);
                color: var(--desert-night);
                vertical-align: middle;
            }

            .cms-list tbody tr:hover {
                background: var(--desert-sand-soft);
            }

            .cms-list tr>:first-child {
                padding-left: 1.25rem;
            }

            .cms-list tr>:last-child {
                padding-right: 1rem;
            }

            .cms-list .num {
                text-align: right;
                white-space: nowrap;
                font-variant-numeric: tabular-nums;
            }

            .cms-list .step {
                width: 190px;
                padding-left: 2.25rem;
                white-space: nowrap;
            }

            .cms-list .switch {
                width: 110px;
                white-space: nowrap;
            }

            .cms-list .menu {
                width: 56px;
                text-align: right;
            }

            .cms-list .row-title {
                color: var(--desert-night);
                font-weight: 600;
                overflow-wrap: anywhere;
            }

            .cms-list a.row-title:hover {
                color: var(--desert-terracotta-dark);
                text-decoration: underline;
            }

            .cms-list .row-meta {
                color: var(--desert-muted);
                font-size: 0.85rem;
            }

            /* English next to Arabic */
            .cms-list .row-titles {
                display: grid;
                gap: 0.25rem 2rem;
                align-items: center;
            }

            .cms-list .row-arabic {
                font-family: 'Amiri', serif;
                font-size: 1.15rem;
                line-height: 1.6;
            }

            @media (min-width: 768px) {
                .cms-list .row-titles {
                    grid-template-columns: 1fr 1fr;
                }
            }

            .cms-list .form-switch {
                display: flex; /* the switch floats, so a text below it would slide under it */
                margin: 0;
                min-height: 0;
            }

            .cms-list .form-switch .form-check-input {
                width: 2.5em;
                height: 1.3em;
                flex-shrink: 0;
                margin-top: 0;
                cursor: pointer;
            }

            .cms-list .switch .row-meta {
                margin-top: 0.25rem;
            }

            @media (max-width: 767.98px) {
                .cms-list>.list-filters,
                .cms-list>.list-pages {
                    padding: 0.85rem 1rem;
                }
                .cms-list .list-filters,
                .cms-list .list-filters .form-control,
                .cms-list .list-filters .form-select {
                    width: 100%;
                    max-width: none !important;
                }

                .cms-list thead {
                    display: none;
                }

                .cms-list tbody tr {
                    display: grid;
                    grid-template-columns: 1fr auto auto;
                    align-items: start;
                    gap: 0.5rem 0.75rem;
                    padding: 0.85rem 1rem;
                    border-top: 1px solid var(--desert-line);
                }

                .cms-list tbody td {
                    display: none;
                    border: 0;
                    padding: 0 !important;
                    width: auto !important;
                }

                .cms-list tbody td.main {
                    display: block;
                    grid-column: 1 / 3;
                }

                .cms-list tbody td.menu {
                    display: block;
                    grid-column: 3;
                    grid-row: 1;
                }

                .cms-list tbody td.step {
                    display: block;
                    grid-column: 1;
                    grid-row: 2;
                }

                .cms-list tbody td.switch {
                    display: block;
                    grid-column: 2 / 4;
                    grid-row: 2;
                }
            }
        </style>
    @endpush
@endonce

<section class="cms-list">
    @isset($filters)
        <div class="list-filters">{{ $filters }}</div>
    @endisset
    @if ($isEmpty)
        <div class="text-center border-top px-3 py-5">{{ $empty ?? 'Nothing here yet.' }}</div>
    @else
        <table>
            <thead>
                <tr>{{ $head }}</tr>
            </thead>
            <tbody>{{ $slot }}</tbody>
        </table>

        @if ($pager)
        <div class="d-none text-center border-top px-3 py-5" data-no-match>
            <p class="mb-2">Nothing matches here.</p>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="clearRowFilters()">Show all</button>
        </div>

        <div class="list-pages border-top d-flex flex-wrap align-items-center gap-3" data-pager>
            <span data-range>
                @if ($pages)
                    Showing {{ $pages->firstItem() }} to {{ $pages->lastItem() }} of {{ number_format($pages->total()) }}
                @endif
            </span>
            <select class="form-select w-auto" aria-label="Rows per page"
                @if ($pages) name="per_page" form="{{ $form }}" onchange="this.form.submit()" @else data-per-page autocomplete="off" @endif>
                @foreach ([10, 25, 50, 100] as $size)
                    <option value="{{ $size }}" @selected($pages?->perPage() === $size)>{{ $size }} per page</option>
                @endforeach
            </select>
            <nav class="ms-md-auto" aria-label="Pages">
                <ul class="pagination mb-0 flex-wrap">
                    @if ($pages?->hasPages())
                        @php
                            $current = $pages->currentPage();
                            $last    = $pages->lastPage();
                            $shown   = array_filter(array_unique([1, $current - 1, $current, $current + 1, $last]), fn($page) => $page >= 1 && $page <= $last);
                            $before  = 0;
                        @endphp
                        <li class="page-item {{ $current === 1 ? 'disabled' : '' }}">
                            <a class="page-link" aria-label="Previous page" @if ($current > 1) href="{{ $pages->previousPageUrl() }}" @endif>‹</a>
                        </li>
                        @foreach ($shown as $page)
                            @if ($page > $before + 1)
                                <li class="page-item disabled"><span class="page-link">…</span></li>
                            @endif
                            <li class="page-item {{ $page === $current ? 'active' : '' }}">
                                <a class="page-link" href="{{ $pages->url($page) }}" @if ($page === $current) aria-current="page" @endif>{{ $page }}</a>
                            </li>
                            @php $before = $page; @endphp
                        @endforeach
                        <li class="page-item {{ $current === $last ? 'disabled' : '' }}">
                            <a class="page-link" aria-label="Next page" @if ($current < $last) href="{{ $pages->nextPageUrl() }}" @endif>›</a>
                        </li>
                    @endif
                </ul>
            </nav>
        </div>
        @endif
    @endif
</section>
