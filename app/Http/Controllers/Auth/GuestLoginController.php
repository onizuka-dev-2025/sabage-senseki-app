<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GuestLoginController extends Controller
{
    /**
     * 見本の戦績が入った共用アカウントでログインする（パスワードは使わない）。
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $guest = User::query()->firstWhere('role', UserRole::Guest);

        if ($guest === null) {
            return back()->withErrors(['guest' => '今はゲストログインを使えません。']);
        }

        Auth::login($guest);
        $request->session()->regenerate();

        return redirect()->route('home');
    }
}
