<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Contact\StoreRequest;
use App\Mail\ContactMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function changeLanguage(string $lang): RedirectResponse
    {
        if (array_key_exists($lang, config('app.languages'))) {
            session()->put('lang', $lang);
            app()->setLocale($lang);
        }

        return redirect()->back();
    }

    public function index(): View
    {
        return view('app.index');
    }

    public function showForm(): View
    {
        return view('app.contact');
    }

    public function sendMail(StoreRequest $request): RedirectResponse
    {
        Mail::to('islamicstudyportal@gmail.com')->send(new ContactMail($request->validated()));

        return back()->with('success', 'Your message has been sent!');
    }
}
