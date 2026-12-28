<?php

namespace App\Http\Middleware;

use App\Services\ActivityLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! in_array($user->role->value, $roles, true)) {
            try {
                app(ActivityLogger::class)->log(
                    action: 'security.forbidden',
                    description: "Akses ditolak (403) untuk {$user->email} ke {$request->method()} /{$request->path()}.",
                    subject: $user,
                    properties: [
                        'method' => $request->method(),
                        'path' => $request->path(),
                        'required_roles' => $roles,
                    ],
                    request: $request,
                    userId: $user->id
                );
            } catch (\Throwable) {
                // Do not bypass 403 if logging fails.
            }

            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}
