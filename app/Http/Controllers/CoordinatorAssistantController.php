<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAssistantRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CoordinatorAssistantController extends Controller
{
    public function index(): View
    {
        return view('coordinator.assistants.index', [
            'pendingAssistants' => User::query()
                ->where('role', 'assistant')
                ->where('approval_status', 'pending')
                ->orderBy('created_at')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('coordinator.assistants.create');
    }

    public function store(StoreAssistantRequest $request): RedirectResponse
    {
        User::create([
            ...$request->safe()->only(['name', 'email', 'password']),
            'role' => 'assistant',
            'approval_status' => 'approved',
        ]);

        return redirect()->route('coordinator.assistants.create')
            ->with('status', 'Akun asisten berhasil dibuat.');
    }

    public function approve(User $assistant): RedirectResponse
    {
        abort_unless($assistant->role === 'assistant', 404);

        $approved = User::query()
            ->whereKey($assistant->getKey())
            ->where('role', 'assistant')
            ->where('approval_status', 'pending')
            ->update([
                'approval_status' => 'approved',
                'updated_at' => now(),
            ]);

        if ($approved !== 1) {
            return redirect()->route('coordinator.assistants.index')
                ->with('error', 'Pendaftaran ini tidak lagi menunggu persetujuan.');
        }

        return redirect()->route('coordinator.assistants.index')
            ->with('status', 'Akun asisten berhasil disetujui.');
    }
}
