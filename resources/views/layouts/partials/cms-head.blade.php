{{-- Tab title and icons of both CMS layouts. A page names itself with @section('title', '...'); page-header and list-head do it from their title. --}}
<title>@hasSection('title')@yield('title') | @endif{{ 'Al-Athar CMS' }}</title>
@php
    $icon = fn(string $file) => asset("img/$file") . '?v=' . filemtime(public_path("img/$file"));
@endphp
<link rel="icon" href="{{ $icon('favicon.ico') }}" sizes="48x48" />
<link rel="icon" href="{{ $icon('favicon-16x16.png') }}" type="image/png" sizes="16x16" />
<link rel="icon" href="{{ $icon('favicon-32x32.png') }}" type="image/png" sizes="32x32" />
<link rel="apple-touch-icon" href="{{ $icon('apple-touch-icon.png') }}" />
<meta name="theme-color" content="#F7F3EB" />
