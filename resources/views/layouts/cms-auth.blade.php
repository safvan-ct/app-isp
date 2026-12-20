<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />

    <meta name="csrf-token" content="{{ csrf_token() }}">

    @include('layouts.partials.cms-head')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Noto+Sans+Devanagari:wght@400;500;600;700&family=Noto+Sans+Malayalam:wght@400;500;600;700&family=Roboto:wght@400;500;700&display=swap" />
    <link rel="stylesheet" href="{{ asset('cms/css/style.css') }}" id="main-style-link" />
    <link rel="stylesheet" href="{{ asset('cms/css/style-preset.css') }}" />
    <link rel="stylesheet" href="{{ asset('cms/css/theme.css') }}?v={{ filemtime(public_path('cms/css/theme.css')) }}" />
    <link rel="stylesheet" href="{{ asset('cms/css/mobile.css') }}?v={{ filemtime(public_path('cms/css/mobile.css')) }}" />
</head>

<body data-pc-preset="desert">
    <div class="loader-bg">
        <div class="loader-track">
            <div class="loader-fill"></div>
        </div>
    </div>

    <div class="auth-main">
        <div class="auth-wrapper v3">
            <div class="auth-form">
                <div class="card mt-5">
                    <div class="card-body">
                        <a href="#" class="d-flex justify-content-center mt-1 text-primary" style="font-family: 'Amiri', serif; font-size: 3rem; font-weight: bold; text-decoration: none;">
                            الأثار
                        </a>

                        @yield('content')
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Required Js -->
    <script src="{{ asset('cms/js/script.js') }}"></script>
    <script src="{{ asset('cms/js/plugins/feather.min.js') }}"></script>
</body>

</html>
