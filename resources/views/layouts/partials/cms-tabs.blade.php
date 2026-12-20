{{-- Phones and tablets: tabs at the bottom and the "More" sheet. Design: public/cms/css/mobile.css --}}
@php
    $tabs = \App\Support\CmsMenu::tabs($menu);
    $more = \App\Support\CmsMenu::more($menu);
    $isMoreActive = !collect($tabs)->contains('active', true);
@endphp

<nav class="app-tabs" aria-label="Main navigation">
    @foreach ($tabs as $tab)
        <a href="{{ $tab['url'] }}" @class(['app-tab', 'active' => $tab['active']])>
            <i class="ti {{ $tab['icon'] }}" aria-hidden="true"></i>
            <span>{{ $tab['tab'] }}</span>
        </a>
    @endforeach
    <button type="button" @class(['app-tab', 'active' => $isMoreActive]) data-bs-toggle="offcanvas" data-bs-target="#moreSheet"
        aria-controls="moreSheet">
        <i class="ti ti-dots" aria-hidden="true"></i>
        <span>More</span>
    </button>
</nav>

<div class="offcanvas offcanvas-bottom app-sheet" tabindex="-1" id="moreSheet" aria-labelledby="moreSheetTitle">
    <div class="offcanvas-header">
        <h2 class="h5 fw-bold mb-0" id="moreSheetTitle">More</h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        @foreach ($more as $page)
            <a href="{{ $page['url'] }}" @class(['app-sheet-link', 'active' => $page['active']])>
                <i class="ti {{ $page['icon'] }}" aria-hidden="true"></i>{{ $page['label'] }}
            </a>
        @endforeach
        <a href="{{ route('cms.profile.edit') }}" @class(['app-sheet-link', 'active' => Route::is('cms.profile.*')])>
            <i class="ti ti-user" aria-hidden="true"></i>Account Settings
        </a>
        <form method="POST" action="{{ route('cms.logout') }}">
            @csrf
            <button type="submit" class="app-sheet-link">
                <i class="ti ti-logout" aria-hidden="true"></i>Logout
            </button>
        </form>
    </div>
</div>
