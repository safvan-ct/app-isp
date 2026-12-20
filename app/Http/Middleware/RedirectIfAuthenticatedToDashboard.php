<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticatedToDashboard
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->role != 'Customer') {
            return redirect()->route('cms.dashboard');
        }

        // A customer has no page here. Sending them on would end in a loop between "/" and the login.
        if (Auth::check()) {
            Auth::guard('web')->logout();
            $request->session()->regenerateToken();
        }

        return $next($request);
    }
}
