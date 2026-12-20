<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

require __DIR__ . '/cms.php';
require __DIR__ . '/auth.php';

// No public pages here: the website is the isp-web project. A signed-in staff member goes on to the dashboard.
Route::get('/', fn() => redirect()->route('cms.login'))->name('home');

// The CMS used to live under /admin: forward old links and bookmarks.
Route::get('admin/{path?}', function (Request $request, string $path = 'dashboard') {
    $query = $request->getQueryString();

    return redirect('/cms/' . $path . ($query ? '?' . $query : ''));
})->where('path', '.*')->name('legacy.admin');
