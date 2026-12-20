{{--
    The Back button of every CMS banner. It comes first in the row of pills (class "banner-pill") and has their height.
    "to" names the screen it opens, for screen readers and the tooltip.
--}}
@props(['href', 'to'])

@once
    @push('styles')
        <style>
            .banner-back,
            .banner-pill {
                display: inline-flex;
                align-items: center;
                min-height: 32px;
                padding: 0.25rem 0.85rem;
                border-radius: 16px;
                font-size: 0.8rem;
                font-weight: 600;
                line-height: 1.4;
            }

            .banner-pill {
                background: rgba(255, 255, 255, 0.16);
                color: #fff;
                overflow-wrap: anywhere;
            }

            .banner-back {
                flex-shrink: 0;
                gap: 0.35rem;
                background: #fff;
                color: var(--desert-night);
            }

            .banner-back:hover {
                background: var(--desert-dune);
                color: var(--desert-night);
            }

            .banner-back:focus-visible {
                outline: 2px solid #fff;
                outline-offset: 2px;
            }
        </style>
    @endpush
@endonce

<a href="{{ $href }}" class="banner-back" title="Back to {{ $to }}" aria-label="Back to {{ $to }}">
    <i class="ti ti-arrow-left" aria-hidden="true"></i> Back
</a>
