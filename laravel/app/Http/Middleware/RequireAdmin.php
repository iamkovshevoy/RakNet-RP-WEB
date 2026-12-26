<?php

namespace App\Http\Middleware;

use App\Services\PanelAuth;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/** The middleware "admin:section": only an administrator whose level opens this section, see config/raknet.php */
class RequireAdmin
{
    public function __construct(private PanelAuth $auth) {}

    public function handle(Request $request, Closure $next, string $section): Response
    {
        $admin = $this->auth->check();
        if ($admin === null) {
            return $request->ajax() ? response('', 403) : redirect()->route('login');
        }

        View::share('admin', $admin);
        if (! PanelAuth::allowed($admin, $section)) {
            return response()->view('admin.denied', ['level' => config("raknet.sections.{$section}")], 403);
        }

        return $next($request);
    }
}
