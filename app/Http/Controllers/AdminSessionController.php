<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminSessionController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->role === 'library_owner') {
            return redirect()->route('admin.categories.index');
        }

        return view('auth.admin-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'phone' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['phone' => 'رقم الهاتف أو كلمة المرور غير صحيحة.'])->onlyInput('phone');
        }

        $user = Auth::user();
        if ($user->role !== 'library_owner' || $user->phone_verified_at === null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return back()->withErrors(['phone' => 'هذا الحساب غير مخوّل للدخول إلى لوحة الإدارة.'])->onlyInput('phone');
        }

        $request->session()->regenerate();
        return redirect()->intended(route('admin.categories.index'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
