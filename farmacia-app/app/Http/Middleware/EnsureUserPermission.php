<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        if ($user !== null && $user->hasPermission($permission)) {
            return $next($request);
        }

        app(AuditLogger::class)->record('authorization.denied', details: ['required_permission' => $permission], actor: $user);
        abort(Response::HTTP_FORBIDDEN);
    }
}
