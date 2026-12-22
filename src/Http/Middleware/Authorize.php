<?php

declare(strict_types=1);

namespace Pushimo\LaravelDashboard\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Pushimo\LaravelDashboard\Access;
use Symfony\Component\HttpFoundation\Response;

class Authorize
{
    public function __construct(private readonly Access $access)
    {
    }

    public function handle(Request $request, \Closure $next): Response
    {
        $user = $request->user();
        if ($this->access->allows($user)) {
            return $next($request);
        }
        if ($user === null && !$request->expectsJson() && Route::has('login')) {
            return redirect()->guest(route('login'));
        }
        abort(403);
    }
}
