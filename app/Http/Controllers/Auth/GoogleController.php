<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect()
    {
        abort_unless(config('services.google.client_id'), 404, 'Google sign-in is not configured.');

        return Socialite::driver('google')->redirect();
    }

    public function callback()
    {
        $google = Socialite::driver('google')->user();

        $user = User::firstOrCreate(
            ['email' => $google->getEmail()],
            ['name' => $google->getName() ?: $google->getEmail(), 'password' => Str::random(40), 'email_verified_at' => now()],
        );
        Auth::login($user, remember: true);

        return redirect()->intended('/dashboard');
    }
}
