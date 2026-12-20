<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssistantRegistrationRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AssistantRegistrationController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(AssistantRegistrationRequest $request): RedirectResponse
    {
        User::create([
            ...$request->safe()->only(['name', 'email', 'password']),
            'role' => 'assistant',
            'approval_status' => 'pending',
        ]);

        return redirect()->route('login')
            ->with('status', 'Pendaftaran berhasil. Akun dapat digunakan setelah disetujui Koordinator.');
    }
}
