<?php

namespace App\Http\Middleware;

use App\Enums\RoleName;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticatedByRole
{
    /**
     * Redirect active authenticated users to their authorized dashboard and clear
     * inactive or unsupported sessions to prevent redirect loops on guest routes.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (! Auth::guard($guard)->check()) {
                continue;
            }

            $user = Auth::guard($guard)->user();
            $user?->loadMissing('role');
            $roleName = $user?->role?->nama_role;

            if (! $user || ! (bool) $user->is_active || ! in_array($roleName, [RoleName::ADMIN->value, RoleName::ORMAWA->value], true)) {
                Auth::guard($guard)->logout();

                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                break;
            }

            if ($roleName === RoleName::ADMIN->value) {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route('ormawa.dashboard');
        }

        return $next($request);
    }
}
