{{-- One language of a lesson: "English: online". Needs allTranslations and allContents. --}}
@props(['lesson', 'lang'])

@php
    $state = $lesson->state($lang);
    $look = [
        'online' => ['bg-light-success text-success', 'ti-circle-check'],
        'review' => ['bg-light-warning text-warning', 'ti-eye'],
        'missing' => ['bg-light text-muted', 'ti-circle-dashed'],
    ][$state->value];
@endphp

<span class="badge {{ $look[0] }} fw-semibold" style="font-size: 0.78rem">
    <i class="ti {{ $look[1] }}" aria-hidden="true"></i> {{ config("app.languages.{$lang}") }}: {{ Str::lcfirst($state->label()) }}
</span>
