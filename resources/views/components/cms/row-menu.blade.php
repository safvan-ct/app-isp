{{-- The "…" menu of a list row. Fill it with <li><a class="dropdown-item">. "fixed" keeps the table from cutting it off. --}}
@props(['label'])

<div class="dropdown">
    <button type="button" class="btn btn-sm btn-link text-dark px-2" data-bs-toggle="dropdown"
        data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="More for {{ $label }}">
        <i class="ti ti-dots" style="font-size: 20px"></i>
    </button>
    <ul class="dropdown-menu dropdown-menu-end">{{ $slot }}</ul>
</div>
