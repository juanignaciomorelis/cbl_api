<?php

namespace App\Http\Middleware;

use App\Providers\Addons\Facades\JWTAuth;
use Closure;
use Illuminate\Http\Request;

class TestUserFeatureFlag
{
    /**
     * Handle an incoming request.
     *
     * @param \Illuminate\Http\Request $request
     * @param \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse) $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $authenticatedUser = JWTAuth::user();
        $isUserAuthorized = !empty($authenticatedUser) && $authenticatedUser->isContabiliumUser();
        return $isUserAuthorized ? $next($request) : response(null, 401);
    }
}
