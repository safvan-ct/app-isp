{{--
    Top of the Quran, Hadith and LMS screens: title, buttons (slot "actions") and stats.

    path: [label => link] of the screens above this one, shown over the title. The last one is the back arrow on phones.

    stats: [[label, number, what a click does (optional)]]. A click is ['filter' => [name, value]] for a list that is
    fully on the page (see filterRows() in custom.js), or ['url' => ...]. "visible" marks the number that follows the switches.
    "count" makes the number follow the filters marked data-scope: '' counts the rows, 'name=value' the rows whose
    data-name is value (see countRows() in custom.js).
--}}
@props(['title', 'stats' => [], 'path' => []])

@section('title', $title)
@if ($path)
    @section('back', end($path))
@endif

@push('styles')
    <style>
        .list-page {
            max-width: 1240px;
            margin: 0 auto;
        }

        .list-page h1 {
            font-size: 1.5rem;
            font-weight: 700;
            line-height: 1.3;
            color: var(--desert-night);
            margin: 0;
        }

        .list-path {
            margin-bottom: 0.25rem;
            color: var(--desert-muted);
            font-weight: 500;
        }

        .list-path a {
            color: var(--desert-terracotta-dark);
        }

        .list-path a:hover {
            text-decoration: underline;
        }

        .list-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
            margin: 1.25rem 0;
        }

        .list-stats>* {
            display: block;
            padding: 1rem 1.25rem;
            background: #fff;
            border: 1px solid var(--desert-dune);
            border-radius: 10px;
            text-align: left;
            color: var(--desert-muted);
            font-weight: 500;
        }

        .list-stats a:hover,
        .list-stats button:hover {
            border-color: var(--bs-primary);
            color: var(--desert-terracotta-dark);
        }

        .list-stats strong {
            display: block;
            font-size: 1.6rem;
            line-height: 1.25;
            font-weight: 700;
            color: var(--desert-night);
            font-variant-numeric: tabular-nums;
        }

        /* The top bar of the app shows the title and a back arrow */
        @media (max-width: 1024px) {
            .list-path {
                display: none;
            }
        }

        @media (max-width: 767.98px) {
            .list-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.75rem;
            }

            .list-stats>* {
                padding: 0.75rem 1rem;
            }
        }
    </style>
@endpush

<div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
        @if ($path)
            <nav class="list-path" aria-label="Path">
                @foreach ($path as $label => $link)
                    <a href="{{ $link }}">{{ $label }}</a> <span aria-hidden="true">/</span>
                @endforeach
            </nav>
        @endif
        <h1>{{ $title }}</h1>
    </div>
    <div class="d-flex flex-wrap gap-2">{{ $actions ?? '' }}</div>
</div>

@if ($stats)
<div class="list-stats">
    @foreach ($stats as $stat)
        @php
            [$label, $number] = $stat;
            $click = $stat[2] ?? [];
            $marker = !empty($click['visible']) ? 'data-visible-count' : '';
            if (array_key_exists('count', $click)) {
                $marker = 'data-count="' . e($click['count']) . '"';
            }
        @endphp
        @if (isset($click['filter']))
            <button type="button" data-set-filter="{{ $click['filter'][0] }}" data-value="{{ $click['filter'][1] }}"><strong {{ $marker }}>{{ number_format($number) }}</strong> {{ $label }}</button>
        @elseif (isset($click['url']))
            <a href="{{ $click['url'] }}"><strong {{ $marker }}>{{ number_format($number) }}</strong> {{ $label }}</a>
        @else
            <div><strong {{ $marker }}>{{ number_format($number) }}</strong> {{ $label }}</div>
        @endif
    @endforeach
</div>
@endif
