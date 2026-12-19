<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /** Rows per page, as chosen in <x-cms.list>. */
    protected function perPage(Request $request): int
    {
        $perPage = $request->integer('per_page');

        return in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;
    }
}
