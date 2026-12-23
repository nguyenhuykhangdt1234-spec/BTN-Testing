<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\DefectSwitch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(private readonly DefectSwitch $defects) {}

    public function create(): View { return view('auth.login'); }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:50'],
        ], [
            'login.required' => 'Vui lòng nhập thông tin username',
            'login.max' => 'Username có nhiều nhất 50 ký tự',
            'password.required' => 'Vui lòng nhập thông tin password',
            'password.max' => 'Password có nhiều nhất 50 ký tự',
        ]);
        $user = User::where('username', $credentials['login'])->orWhere('email', $credentials['login'])->first();

        if (! $user) {
            $message = $this->defects->active('auth_user_enumeration')
                ? 'Tài khoản không tồn tại.'
                : 'Thông tin đăng nhập không hợp lệ.';
            return back()->withErrors(['login' => $message])->onlyInput('login');
        }
        if ($user->status !== 'active') {
            return back()->withErrors(['login' => 'Thông tin đăng nhập không hợp lệ.'])->onlyInput('login');
        }
        if ($user->locked_until?->isFuture()) {
            return back()->withErrors(['login' => 'Tài khoản đang tạm khóa. Vui lòng thử lại sau.'])->onlyInput('login');
        }
        if (! Hash::check($credentials['password'], $user->password)) {
            $attempts = $user->failed_login_count + 1;
            $lockThreshold = $this->defects->active('auth_lock_after_six') ? 6 : 5;
            $user->update([
                'failed_login_count' => $attempts >= $lockThreshold ? 0 : $attempts,
                'locked_until' => $attempts >= $lockThreshold ? now()->addMinutes(15) : null,
            ]);
            return back()->withErrors(['login' => 'Thông tin đăng nhập không hợp lệ.'])->onlyInput('login');
        }

        $user->update(['failed_login_count' => 0, 'locked_until' => null]);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('success', 'Bạn đã đăng xuất an toàn.');
    }
}
