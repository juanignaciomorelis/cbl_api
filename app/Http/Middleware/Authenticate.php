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

        $userId = $this->mockJwtService()->decode($jwt);

        //falta validar validez
        if (empty($jwt)) {
            return response(null,401);
        }

        $next($request);
    }

    private function mockJwtService()
    {
        return new JwtService();
    }
}