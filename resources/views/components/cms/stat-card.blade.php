{{--
    One number with an icon, as on the dashboard and in Import Logs. Put it in a <div class="row g-3">.

    color: Bootstrap colour name. note: small line below the number. href: the screen behind the number.
--}}
@props(['label', 'icon', 'color', 'value', 'note' => null, 'href' => null])

@once
    @push('styles')
        <style>
            .stats-card {
                display: flex;
                align-items: center;
                height: 100%;
                padding: 1rem;
                border-radius: 16px;
                background: #ffffff;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
                color: inherit;
            }

            a.stats-card:hover,
            a.stats-card:focus-visible {
                color: inherit;
                box-shadow: 0 0 0 1px var(--bs-primary), 0 4px 20px rgba(0, 0, 0, 0.08);
            }

            .stats-icon-bg {
                flex-shrink: 0;
                width: 54px;
                height: 54px;
                border-radius: 14px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 26px;
            }
        </style>
    @endpush
@endonce

<div class="col-xl-3 col-md-6">
    <{{ $href ? 'a' : 'div' }} class="stats-card" @if ($href) href="{{ $href }}" @endif>
        <div class="stats-icon-bg bg-light-{{ $color }} text-{{ $color }} me-3">
            <i class="ti {{ $icon }}"></i>
        </div>
        <div>
            <h6 class="text-muted mb-1 text-uppercase fw-semibold" style="font-size: 0.75rem; letter-spacing: 0.5px;">{{ $label }}</h6>
            <h4 class="mb-0 fw-bold">{{ $value }}</h4>
            @if ($note)
                <div class="text-muted small mt-1">{{ $note }}</div>
            @endif
        </div>
    </{{ $href ? 'a' : 'div' }}>
</div>
