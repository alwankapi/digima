<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\LoginActivity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        return redirect()->route('workspace', ['role' => $request->user()->role->value, 'page' => 'dashboard']);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        LoginActivity::create(['user_id' => $user->id, 'user_name' => $user->name, 'role' => $user->role?->value, 'campuses' => $user->campuses()->pluck('code')->all(), 'successful' => true, 'logged_in_at' => now(), 'event' => 'logout']);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
