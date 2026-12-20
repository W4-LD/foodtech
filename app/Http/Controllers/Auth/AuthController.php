<?php

namespace App\Http\Controllers\Auth;

use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('These credentials do not match an active account.')]);
        }
        $request->session()->regenerate();

        return redirect()->intended(route($request->user()->homeRoute()));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9 ]{9,15}$/'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'], 'email' => mb_strtolower($data['email']), 'phone' => $data['phone'],
                'password' => Hash::make($data['password']), 'role_id' => Role::idFor(RoleName::Customer), 'is_active' => true,
                'locale' => app()->getLocale(),
            ]);
            $user->customer()->create([]);

            return $user;
        });
        Auth::login($user);
        $request->session()->regenerate();
        \App\Services\Notify::user($user, 'welcome', ['name' => $user->name], route('account.dashboard'), 'success');
        \App\Services\Notify::admins('customer_registered', ['name' => $user->name], route('admin.customers'));

        return redirect()->intended(route('account.dashboard'))->with('success', __('Welcome to FoodTech!'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
