{{--
    Top of the Hadith Collections, Books and Chapters screens: title, buttons (slot "actions") and stats.

    stats: [[label, number, what a click does (optional)]]. A click is ['filter' => [name, value]] for a list that is
    fully on the page (see filterRows() in custom.js), or ['url' => ...]. "visible" marks the number that follows the switches.
--}}
@props(['title', 'stats'])

@push('styles')
    <style>
        .hadith-page {
            max-width: 1240px;
            margin: 0 auto;
        }

        .hadith-page h1 {
            font-size: 1.5rem;
            font-weight: 700;
            line-height: 1.3;
            color: #111936;
            margin: 0;
        }

        .hadith-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
            margin: 1.25rem 0;
        }

        .hadith-stats>* {
            display: block;
            padding: 1rem 1.25rem;
            background: #fff;
            border: 1px solid #dfe4ec;
            border-radius: 10px;
            text-align: left;
            color: #4a5568;
            font-weight: 500;
        }

        .hadith-stats a:hover,
        .hadith-stats button:hover {
            border-color: var(--bs-primary);
            color: #0f4c96;
        }

        .hadith-stats strong {
            display: block;
            font-size: 1.6rem;
            line-height: 1.25;
            font-weight: 700;
            color: #111936;
            font-variant-numeric: tabular-nums;
        }

        @media (max-width: 767.98px) {
            .hadith-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.75rem;
            }

            .hadith-stats>* {
                padding: 0.75rem 1rem;
            }
        }
    </style>
@endpush

<div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
    <h1>{{ $title }}</h1>
    <div class="d-flex flex-wrap gap-2">{{ $actions ?? '' }}</div>
</div>

<div class="hadith-stats">
    @foreach ($stats as $stat)
        @php
            [$label, $number] = $stat;
            $click = $stat[2] ?? [];
            $marker = !empty($click['visible']) ? 'data-visible-count' : '';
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
