@extends('layouts.cms')

@section('content')
    @forelse ($groups as $title => $cards)
        <h2 class="h5 fw-bold text-dark mb-3">{{ $title }}</h2>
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
