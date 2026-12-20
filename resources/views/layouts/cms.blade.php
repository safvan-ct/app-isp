<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui" />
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
        $route = Route::currentRouteName();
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
                    <li class="pc-item">
                        <a href="{{ route('cms.dashboard') }}" class="pc-link">
                            <span class="pc-micon"><i class="ti ti-dashboard"></i></span>
                            <span class="pc-mtext">Dashboard</span>
                        </a>
                    </li>

                    @hasanyrole('Developer|Owner|Admin|Quran Admin|Quran Staff')
                        <li
                            class="pc-item pc-hasmenu {{ Str::is('cms.quran-chapters.*', $route) ||
                            Str::is('cms.quran-chapter-translations.*', $route) ||
                            Str::is('cms.quran-verses.*', $route) ||
                            Str::is('cms.quran-verse-translations.*', $route)
                                ? 'active pc-trigger'
                                : '' }}">
                            <a href="javascript:void(0)" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-book"></i></span>
                                <span class="pc-mtext">Quran</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu">
                                <li
                                    class="pc-item {{ Str::is('cms.quran-chapters.*', $route) || Str::is('cms.quran-chapter-translations.*', $route)
                                        ? 'active'
                                        : '' }}">
                                    <a class="pc-link" href="{{ route('cms.quran-chapters.index') }}">Chapters</a>
                                </li>

                                <li class="pc-item {{ Str::is('cms.quran-verses.*', $route) || Str::is('cms.quran-verse-translations.*', $route) ? 'active' : '' }}">
                                    <a class="pc-link" href="{{ route('cms.quran-verses.index') }}">Verses</a>
                                </li>
                            </ul>
                        </li>
                    @endhasanyrole

                    @hasanyrole('Developer|Owner|Admin|Hadith Admin|Hadith Staff')
                        <li
                            class="pc-item pc-hasmenu {{ Str::is('cms.hadith-collections.*', $route) ||
                            Str::is('cms.hadith-collection-translations.*', $route) ||
                            Str::is('cms.hadith-books.*', $route) ||
                            Str::is('cms.hadith-book-translations.*', $route) ||
                            Str::is('cms.hadith-chapters.*', $route) ||
                            Str::is('cms.hadith-chapter-translations.*', $route) ||
                            Str::is('cms.hadith-verses.*', $route) ||
                            Str::is('cms.hadith-verse-translations.*', $route)
                                ? 'active pc-trigger'
                                : '' }}">
                            <a href="javascript:void(0)" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-notes"></i></span>
                                <span class="pc-mtext">Hadith</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu">
                                <li
                                    class="pc-item {{ Str::is('cms.hadith-collections.*', $route) || Str::is('cms.hadith-collection-translations.*', $route)
                                        ? 'active'
                                        : '' }}">
                                    <a class="pc-link" href="{{ route('cms.hadith-collections.index') }}">Collections</a>
                                </li>

                                <li
                                    class="pc-item {{ Str::is('cms.hadith-books.*', $route) || Str::is('cms.hadith-book-translations.*', $route)
                                        ? 'active'
                                        : '' }}">
                                    <a class="pc-link" href="{{ route('cms.hadith-books.index') }}">Books</a>
                                </li>

                                <li
                                    class="pc-item {{ Str::is('cms.hadith-chapters.*', $route) || Str::is('cms.hadith-chapter-translations.*', $route)
                                        ? 'active'
                                        : '' }}">
                                    <a class="pc-link" href="{{ route('cms.hadith-chapters.index') }}">Chapters</a>
                                </li>

                                <li
                                    class="pc-item {{ Str::is('cms.hadith-verses.*', $route) || Str::is('cms.hadith-verse-translations.*', $route)
                                        ? 'active'
                                        : '' }}">
                                    <a class="pc-link" href="{{ route('cms.hadith-verses.index') }}">Verses</a>
                                </li>
                            </ul>
                        </li>
                    @endhasanyrole

                    @can('view import-logs')
                        <li class="pc-item {{ Str::is('cms.import-logs.*', $route) ? 'active' : '' }}">
                            <a href="{{ route('cms.import-logs.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-history"></i></span>
                                <span class="pc-mtext">Import Logs</span>
                            </a>
                        </li>
                    @endcan

                    @can('view courses')
                        <li
                            class="pc-item pc-hasmenu {{ Str::is('cms.courses.*', $route) ||
                            Str::is('cms.course-translations.*', $route) ||
                            Str::is('cms.chapters.*', $route) ||
                            Str::is('cms.chapter-translations.*', $route) ||
                            Str::is('cms.lessons.*', $route) ||
                            Str::is('cms.lesson-translations.*', $route)
                                ? 'active pc-trigger'
                                : '' }}">
                            <a href="javascript:void(0)" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-school"></i></span>
                                <span class="pc-mtext">LMS</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu">
                                <li
                                    class="pc-item {{ Str::is('cms.courses.*', $route) || Str::is('cms.course-translations.*', $route)
                                        ? 'active'
                                        : '' }}">
                                    <a class="pc-link" href="{{ route('cms.courses.index') }}">Courses</a>
                                </li>
                                <li
                                    class="pc-item {{ Str::is('cms.chapters.*', $route) || Str::is('cms.chapter-translations.*', $route)
                                        ? 'active'
                                        : '' }}">
                                    <a class="pc-link" href="{{ route('cms.chapters.index') }}">Chapters</a>
                                </li>
                                <li
                                    class="pc-item {{ Str::is('cms.lessons.*', $route) || Str::is('cms.lesson-translations.*', $route)
                                        ? 'active'
                                        : '' }}">
                                    <a class="pc-link" href="{{ route('cms.lessons.index') }}">Lessons</a>
                                </li>
                            </ul>
                        </li>
                    @endcan

                    @can('view users')
                        <li class="pc-item {{ Route::currentRouteName() == 'cms.users.index' ? 'active' : '' }}"
                            class="pc-link">
                            <a href="{{ route('cms.users.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-users"></i></span>
                                <span class="pc-mtext">Users</span>
                            </a>
                        </li>
                    @endcan

                    @if (auth()->user()->hasRole('Developer') ||
                            auth()->user()->hasAnyPermission('view staffs', 'view roles'))
                        <li
                            class="pc-item pc-hasmenu
                        {{ Str::is('permissions.*', Route::currentRouteName()) ||
                        Str::is('roles.*', Route::currentRouteName()) ||
                        Str::is('staffs.*', Route::currentRouteName())
                            ? 'active pc-trigger'
                            : '' }}">
                            <a href="javascript:void(0)" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-user-check"></i></span>
                                <span class="pc-mtext">Staffs and Roles</span>
                                <span class="pc-arrow"><i data-feather="chevron-right"></i></span>
                            </a>
                            <ul class="pc-submenu">
                                @can('view staffs')
                                    <li
                                        class="pc-item {{ Route::currentRouteName() == 'cms.staffs.index' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('cms.staffs.index') }}">Staffs</a>
                                    </li>
                                @endcan

                                @can('view roles')
                                    <li
                                        class="pc-item {{ Route::currentRouteName() == 'cms.roles.index' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('cms.roles.index') }}">Roles</a>
                                    </li>
                                @endcan

                                @role('Developer')
                                    <li
                                        class="pc-item {{ Route::currentRouteName() == 'cms.permissions.index' ? 'active' : '' }}">
                                        <a class="pc-link" href="{{ route('cms.permissions.index') }}">Permissions</a>
                                    </li>
                                @endrole
                            </ul>
                        </li>
                    @endif

                    @can('view settings')
                        <li class="pc-item {{ Route::currentRouteName() == 'cms.settings.index' ? 'active' : '' }}"
                            class="pc-link">
                            <a href="{{ route('cms.settings.index') }}" class="pc-link">
                                <span class="pc-micon"><i class="ti ti-settings"></i></span>
                                <span class="pc-mtext">General Settings</span>
                            </a>
                        </li>
                    @endcan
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
            <ul class="list-unstyled me-auto">
                <li class="pc-h-item header-mobile-collapse">
                    <button type="button" class="pc-head-link" id="sidebar-hide" aria-label="Show or hide the menu">
                        <i class="ti ti-menu-2"></i>
                    </button>
                </li>
                <li class="pc-h-item pc-sidebar-popup">
                    <button type="button" class="pc-head-link" id="mobile-collapse" aria-label="Open the menu">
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
            @yield('content')
        </div>
    </div>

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
