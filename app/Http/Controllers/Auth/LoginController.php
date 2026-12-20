<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        if (! Auth::attempt($request->validated())) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau password yang dimasukkan salah.']);
        }

        $user = $request->user();
        $request->session()->regenerate();

        if ($user->role === 'assistant' && $user->approval_status !== 'approved') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Pendaftaran akun Anda masih menunggu persetujuan Koordinator.']);
        }

        $role = (string) $user->role;

        if (! in_array($role, ['coordinator', 'assistant'], true)) {
            return $this->logoutInvalidRole($request);
        }

        if (! $this->intendedUrlMatchesRole($request, $role)) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended(
            route($role === 'coordinator' ? 'coordinator.dashboard' : 'assistant.dashboard'),
        );
    }

    private function intendedUrlMatchesRole(Request $request, string $role): bool
    {
        $intended = $request->session()->get('url.intended');

        if (! is_string($intended)) {
            return false;
        }

        $path = trim((string) parse_url($intended, PHP_URL_PATH), '/');

        return $path === $role || str_starts_with($path, $role.'/');
    }

    private function logoutInvalidRole(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->withErrors(['email' => 'Akun belum memiliki role yang valid.']);
    }
}
