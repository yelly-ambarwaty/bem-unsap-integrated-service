<?php

namespace App\Http\Middleware;

use App\Enums\RoleName;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Enforce role-based authorization from the authenticated user's database role.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi autentikasi tidak ditemukan.'], 401);
            }

            return redirect()->route('login');
        }

        $user->loadMissing('role');
        $userRole = $user->role?->nama_role;

        $canonicalRoles = [RoleName::ADMIN->value, RoleName::ORMAWA->value];
        $allowedRoles = array_values(array_intersect($roles, $canonicalRoles));

        if (! $userRole || $allowedRoles === [] || ! in_array($userRole, $allowedRoles, true)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak untuk peran akun ini.'], 403);
            }

            abort(403, 'Akses ditolak. Anda tidak memiliki wewenang untuk membuka halaman ini.');
        }

        return $next($request);
    }
}
