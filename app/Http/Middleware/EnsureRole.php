<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user && ($request->routeIs('admin.*') || $request->routeIs('responsable.*'))) {
            return redirect()->route('admin.login');
        }

        if (! $user || ! $user->actif || ! in_array($user->role, $roles, true)) {
            abort(403, 'Accès réservé.');
        }

        return $next($request);
    }
}
