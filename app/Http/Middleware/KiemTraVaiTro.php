<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class KiemTraVaiTro
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Chưa đăng nhập -> chuyển hướng về route 'dang-nhap'
        if (! $user) {
            return redirect()->route('dang-nhap');
        }

        // Đã đăng nhập nhưng không có vai trò phù hợp -> 403
        if (! empty($roles) && ! $user->hasRole(...$roles)) {
            abort(403, 'Bạn không có quyền truy cập.');
        }

        return $next($request);
    }
}
