<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(): View
    {
        abort_unless(config('commercial.saas.enabled'), 404);

        return view('saas.login');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('commercial.saas.enabled'), 404);

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'The supplied credentials could not be verified.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        if ($request->user()->is_admin) {
            return redirect()->intended(route('admin.dashboard'));
        }

        return $request->user()->hasVerifiedEmail()
            ? redirect()->intended(route('saas.workspace.create'))
            : redirect()->route('verification.notice');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('saas.login');
    }
}
