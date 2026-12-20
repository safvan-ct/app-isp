<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui, viewport-fit=cover" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @include('layouts.partials.cms-head')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Roboto:wght@400;500;700&display=swap"
        id="main-font-link" />
    <link rel="stylesheet" href="{{ asset('cms/fonts/phosphor/duotone/style.css') }}" />
    <link rel="stylesheet" href="{{ asset('cms/fonts/tabler-icons.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('cms/fonts/feather.css') }}" />
    <link rel="stylesheet" href="{{ asset('cms/fonts/fontawesome.css') }}" />
    <link rel="stylesheet" href="{{ asset('cms/fonts/material.css') }}" />

    <link rel="stylesheet" href="{{ asset('cms/css/style.css') }}" id="main-style-link" />
    <link rel="stylesheet" href="{{ asset('cms/css/style-preset.css') }}" />
    <link rel="stylesheet" href="{{ asset('cms/css/custom.css') }}" />

    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">
    <link rel="stylesheet" href="{{ asset('cms/css/theme.css') }}?v={{ filemtime(public_path('cms/css/theme.css')) }}" />
    <link rel="stylesheet" href="{{ asset('cms/css/mobile.css') }}?v={{ filemtime(public_path('cms/css/mobile.css')) }}" />

    <style>
        .choices__list--dropdown,
        .choices__list[aria-expanded] {
            z-index: 9999 !important;
        }
    </style>

    @stack('styles')
</head>

<body data-pc-preset="desert">
    @php
        $menu = (new \App\Support\CmsMenu(Auth::user()))->items();
    @endphp

    <div class="loader-bg">
        <div class="loader-track">
            <div class="loader-fill"></div>
        </div>
    </div>

    <nav class="pc-sidebar">
        <div class="navbar-wrapper">
            <div class="m-header d-flex justify-content-center">
                <a href="{{ route('cms.dashboard') }}" class="b-brand text-primary" style="font-family: 'Amiri', serif; font-size: 2.5rem; font-weight: bold; text-decoration: none;">
                    الأثار
                </a>
            </div>

            <div class="navbar-content">
                <ul class="pc-navbar">
                    @foreach ($menu as $item)
                        @if ($item['children'])
                            <li @class(['pc-item pc-hasmenu', 'active pc-trigger' => $item['active']])>
                                <a href="javascript:void(0)" class="pc-link">
                                    <span class="pc-micon"><i class="ti {{ $item['icon'] }}"></i></span>
                                    <span class="pc-mtext">{{ $item['label'] }}</span>
                                    <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                                </a>
                                <ul class="pc-submenu">
                                    @foreach ($item['children'] as $page)
                                        <li @class(['pc-item', 'active' => $page['active']])>
                                            <a class="pc-link" href="{{ $page['url'] }}">{{ $page['label'] }}</a>
                                        </li>
                                    @endforeach
                                </ul>
                            </li>
                        @else
                            <li @class(['pc-item', 'active' => $item['active']])>
                                <a href="{{ $item['url'] }}" class="pc-link">
                                    <span class="pc-micon"><i class="ti {{ $item['icon'] }}"></i></span>
                                    <span class="pc-mtext">{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endif
                    @endforeach
                </ul>
            </div>
        </div>
    </nav>

    @php
        $userName = Auth::user()->name;
        $userRole = Auth::user()->getRoleNames()->first();
    @endphp

    <header class="pc-header">
        <div class="header-wrapper">
            <div class="app-title">
                @hasSection('back')
                    <a href="@yield('back')" class="app-back" aria-label="Back"><i class="ti ti-chevron-left"></i></a>
                @endif
                <span>@yield('title', 'Al-Athar CMS')</span>
            </div>

            <ul class="list-unstyled me-auto">
                <li class="pc-h-item header-mobile-collapse">
                    <button type="button" class="pc-head-link" id="sidebar-hide" aria-label="Show or hide the menu">
                        <i class="ti ti-menu-2"></i>
                    </button>
                </li>
            </ul>

            <ul class="list-unstyled">
                <li class="dropdown pc-h-item">
                    <button type="button" class="profile-toggle" data-bs-toggle="dropdown" aria-expanded="false"
                        aria-label="Account menu of {{ $userName }}">
                        <span class="profile-avatar" aria-hidden="true">{{ Str::upper(Str::substr($userName, 0, 1)) }}</span>
                        <span class="profile-text d-none d-md-block">
                            <span class="profile-name" dir="auto">{{ $userName }}</span>
                            <span class="profile-role">{{ $userRole }}</span>
                        </span>
                        <i class="ti ti-chevron-down d-none d-md-block"></i>
                    </button>

                    <div class="dropdown-menu dropdown-menu-end pc-h-dropdown profile-menu">
                        <div class="profile-text d-md-none">
                            <span class="profile-name" dir="auto">{{ $userName }}</span>
                            <span class="profile-role">{{ $userRole }}</span>
                        </div>

                        <a href="{{ route('cms.profile.edit') }}" class="dropdown-item">
                            <i class="ti ti-settings"></i>
                            <span>Account Settings</span>
                        </a>

                        <form method="POST" action="{{ route('cms.logout') }}">
                            @csrf

                            <button type="submit" class="dropdown-item">
                                <i class="ti ti-logout"></i>
                                <span>Logout</span>
                            </button>
                        </form>
                    </div>
                </li>
            </ul>
        </div>
    </header>

    <div class="pc-container">
        <div class="pc-content pb-4">
            @if (count($pages = \App\Support\CmsMenu::siblings($menu)) > 1)
                <nav class="app-pages" aria-label="Pages of this part">
                    @foreach ($pages as $page)
                        <a href="{{ $page['url'] }}" @class(['active' => $page['active']])>{{ $page['label'] }}</a>
                    @endforeach
                </nav>
            @endif

            @yield('content')
        </div>
    </div>

    @include('layouts.partials.cms-tabs')

    <div id="backdrop-loader" class="backdrop-loader">
        <div class="spinner"></div>
    </div>

    <!-- Required Js -->
    <script src="{{ asset('cms/js/plugins/popper.min.js') }}"></script>
    <script src="{{ asset('cms/js/plugins/simplebar.min.js') }}"></script>
    <script src="{{ asset('cms/js/plugins/bootstrap.min.js') }}"></script>
    {{-- <script src="{{ asset('cms/js/fonts/custom-font.js') }}"></script> --}}
    <script src="{{ asset('cms/js/script.js') }}"></script>
    <script src="{{ asset('cms/js/theme.js') }}"></script>
    <script src="{{ asset('cms/js/plugins/feather.min.js') }}"></script>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>

    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.js"></script>

    <script src="{{ asset('cms/js/custom.js') }}?v={{ filemtime(public_path('cms/js/custom.js')) }}"></script>

    <script>
        window.logoPaths = {
            dark: "{{ asset('img/logo.png') }}",
            light: "{{ asset('img/logo.png') }}"
        };
    </script>

    @stack('scripts')

    <script>
        $(document).ready(function() {
            const dataTableWrapper = $('#dataTable_wrapper .dataTables_filter');
            $('.selectFilter').insertBefore(dataTableWrapper).css('display', 'inline-block');

            if ($('#createBtn').length) {
                $('#createBtn').insertAfter(dataTableWrapper).css('display', 'inline-block');
            }
            if ($('#reorderBtn').length) {
                $('#reorderBtn').insertAfter(dataTableWrapper).css('display', 'inline-block');
            }

            $('#dataTable_wrapper .dataTables_filter').parent().css({
                display: 'flex',
                justifyContent: 'flex-end',
                gap: '5px',
                alignItems: 'center'
            });
        });

        function toggleActive(url) {
            const token = "{{ csrf_token() }}";

            updateStatus(url, token);
        }
    </script>
</body>

</html>
