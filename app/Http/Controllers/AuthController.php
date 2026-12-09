<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('admin.articles');
        }
        $username = $request->isMethod('post') ? $request->request->getString('username') : '';
        $error = null;
        $status = 200;
        if ($request->isMethod('post')) {
            $password = $request->request->getString('password');
            $request->request->remove('password');
            $key = 'login:'.hash('sha256', mb_strtolower(trim($username)).'|'.$request->ip());
            if (RateLimiter::tooManyAttempts($key, 5)) {
                $error = 'ログイン試行の上限に達しました。1分ほど待ってからお試しください。';
                $status = 429;
            } else {
                RateLimiter::hit($key, 60);
                if ($password !== '' && strlen($password) <= 4096 && Auth::attempt([
                    'id' => trim($username), 'password' => $password, 'role' => [User::ADMIN, User::WRITER],
                ])) {
                    RateLimiter::clear($key);
                    $request->session()->regenerate();

                    return redirect()->intended(route('admin.articles'))->setStatusCode(303);
                }
                $error = 'ユーザIDまたはパスワードが正しくありません。';
                $status = 422;
            }
        }

        return response()->view('admin.login', compact('username', 'error'), $status)->header('Cache-Control', 'no-store, private');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login', status: 303);
    }
}
