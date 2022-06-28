<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use App\Http\Services\JwtService;

class Authenticate extends Middleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string[]  ...$guards
     * @return mixed
     *
     * @throws \Illuminate\Auth\AuthenticationException
     */
    public function handle($request, Closure $next, ...$guards)
    {
        $jwt = $request->header('Authorization');

        if (empty($jwt)) {
            return response(null,401);
        }
        
        $jwtServiceObj = $this->mockJwtService();

        $jwt = $jwtServiceObj->clearJwt($jwt);
        $decoded = $jwtServiceObj->decode($jwt);
        
        if (empty($decoded) || !$jwtServiceObj->existJwtRedis($jwt, $decoded)) {
            return response(null,401);
        }

        return $next($request);
    }

    private function mockJwtService()
    {
        return new JwtService();
    }
}