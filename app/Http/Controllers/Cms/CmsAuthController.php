<?php
namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CmsAuthController extends Controller
{
    public function create(): View
    {
        return view('cms.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::attempt($credentials)) {
            return redirect()->route('cms.login')->withErrors(['email' => 'Invalid credentials.']);
        }

        if (Auth::user()->role === 'Customer') {
            Auth::logout();
            return redirect()->route('cms.login')->withErrors(['email' => 'You do not have CMS access.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('cms.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('cms.login');
    }
}
