@extends('layouts.cms')

@section('title', 'Dashboard')

@section('content')
    @forelse ($groups as $title => $cards)
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h5 fw-bold text-dark mb-0">{{ $title }}</h2>
            @if ($title === 'Hadith')
                @can('update hadith-book')
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-3 text-nowrap" data-url="{{ route('cms.hadith-books.reset-counts') }}"
                        onclick="resetCounts(this)"><i class="ti ti-refresh me-1"></i>Reset Counts</button>
                @endcan
            @endif
        </div>
        <div class="row g-3 mb-4">
            @foreach ($cards as $card)
                <x-cms.stat-card :label="$card['label']" :icon="$card['icon']" :color="$card['color']" :value="$card['value']" :note="$card['note'] ?? null"
                    :href="$card['href']" />
            @endforeach
        </div>
    @empty
        <p class="text-muted">There is nothing to show for your role yet.</p>
    @endforelse
@endsection
