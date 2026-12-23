<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class LabBasicAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = User::where('username', (string) $request->getUser())->first();
        $valid = $user && $user->status === 'active' && ! $user->locked_until?->isFuture()
            && Hash::check((string) $request->getPassword(), $user->password);

        if (! $valid) {
            if ($user && ! $user->locked_until?->isFuture()) {
                $attempts = $user->failed_login_count + 1;
                $user->update([
                    'failed_login_count' => $attempts >= 5 ? 0 : $attempts,
                    'locked_until' => $attempts >= 5 ? now()->addMinutes(15) : null,
                ]);
            }
            return response()->json([
                'code' => 'AUTH_INVALID', 'message' => 'Thông tin đăng nhập không hợp lệ hoặc tài khoản đang tạm khóa.',
                'details' => (object) [], 'trace_id' => (string) \Illuminate\Support\Str::uuid(),
            ], 401, ['WWW-Authenticate' => 'Basic realm="Student Portal"']);
        }

        $user->update(['failed_login_count' => 0, 'locked_until' => null]);
        Auth::onceUsingId($user->id);
        $request->setUserResolver(fn () => $user);
        return $next($request);
    }
}
