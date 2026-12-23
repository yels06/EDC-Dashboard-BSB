<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureGlobalAdministrator
{
    public static function allows(User $user): bool
    {
        return $user->is_active && $user->all_branches
            && $user->hasRole('Administrator') && $user->can('settings.manage');
    }

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(self::allows($request->user()), 403);

        return $next($request);
    }
}
