<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    /**
     * Show the administrator sign-in form.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Authenticate an administrator.
     *
     * The message for unknown e-mail and wrong password is identical, and
     * non-administrators are rejected the same way, so the form never reveals
     * which accounts exist.
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'These credentials do not match our records.']);
        }

        $request->session()->regenerate();

        if (! $request->user()->isAdmin()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'These credentials do not match our records.']);
        }

        $intended = $request->session()->pull('url.intended');
        $destination = is_string($intended) && $this->isSafeIntendedUrl($intended, $request)
            ? $intended
            : route('admin.dashboard');

        return redirect()->to($destination);
    }

    /**
     * Only accept an internal path as a post-login destination.
     *
     * Laravel stores the full intended URL in the session. Validating it here
     * as well as restricting trusted hosts prevents a poisoned Host header
     * from turning sign-in into an off-site redirect.
     */
    private function isSafeIntendedUrl(string $url, Request $request): bool
    {
        if (preg_match('/[\x00-\x1F\\\\]/', $url) === 1) {
            return false;
        }

        $parts = parse_url($url);

        if (! is_array($parts)) {
            return false;
        }

        if (isset($parts['scheme']) && ! in_array(strtolower((string) $parts['scheme']), ['http', 'https'], true)) {
            return false;
        }

        if (isset($parts['host'])) {
            if (strtolower((string) $parts['host']) !== strtolower($request->getHost())) {
                return false;
            }

            $port = (int) ($parts['port'] ?? ($request->secure() ? 443 : 80));

            if ($port !== $request->getPort()) {
                return false;
            }
        }

        $path = (string) ($parts['path'] ?? '');

        return str_starts_with($path, '/')
            && ! str_starts_with($path, '//')
            && ! str_contains($path, '\\');
    }

    /**
     * Sign the administrator out.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been signed out.');
    }
}
