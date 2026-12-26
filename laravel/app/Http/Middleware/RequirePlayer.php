<?php

namespace App\Http\Middleware;

use App\Services\CabinetAuth;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The middleware "player": pages for those who are logged in. ReadPlayer has already found the player. */
class RequirePlayer
{
    public function __construct(private CabinetAuth $auth) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->auth->player() === null) {
            return $request->ajax() ? response('', 403) : redirect()->route('cabinet.login');
        }

        return $next($request);
    }
}
