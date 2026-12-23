<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->session()->get('admin_authenticated') === true) {
            return redirect()->route('admin.clients.index');
        }

        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $expectedUsername = (string) config('services.admin_panel.username', '');
        $expectedPassword = (string) config('services.admin_panel.password', '');

        if ($expectedUsername === '' || $expectedPassword === '') {
            return back()
                ->withErrors(['username' => 'Admin credentials are not configured in environment.'])
                ->onlyInput('username');
        }

        $usernameMatches = hash_equals($expectedUsername, (string) $credentials['username']);
        $passwordMatches = hash_equals($expectedPassword, (string) $credentials['password']);

        if ($usernameMatches && $passwordMatches) {
            $request->session()->regenerate();
            $request->session()->put('admin_authenticated', true);
            $request->session()->put('admin_username', $credentials['username']);

            return redirect()->intended(route('admin.clients.index'));
        }

        return back()
            ->withErrors(['username' => 'Invalid username or password.'])
            ->onlyInput('username');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(['admin_authenticated', 'admin_username']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('admin.login')
            ->with('success', 'Logged out successfully.');
    }
}
