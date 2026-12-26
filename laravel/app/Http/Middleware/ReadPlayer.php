<?php

namespace App\Http\Middleware;

use App\Services\CabinetAuth;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/** Every page of the cabinet knows who looks at it */
class ReadPlayer
{
    public function __construct(private CabinetAuth $auth) {}

    public function handle(Request $request, Closure $next): Response
    {
        View::share('player', $this->auth->check());

        return $next($request);
    }
}
