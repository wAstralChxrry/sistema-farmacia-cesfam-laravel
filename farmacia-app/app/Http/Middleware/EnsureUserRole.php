<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $allowedRoles = array_map(static fn (string $role): ?UserRole => UserRole::tryFrom($role), $roles);

        if ($user !== null && in_array($user->role, $allowedRoles, true)) {
            return $next($request);
        }

        app(AuditLogger::class)->record('authorization.denied', details: [
            'required_roles' => $roles,
            'actual_role' => $user?->role?->value,
        ], actor: $user);

        abort(Response::HTTP_FORBIDDEN);
    }
}
