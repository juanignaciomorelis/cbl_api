<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class XSS
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $inputs = $request->all();
        
        array_walk_recursive($inputs, function (&$inputs)
            {
                if(!is_bool($inputs)) {
                    $inputs = escapeshellcmd($inputs);
                }
            }
        );

        if(isset($inputs['password']))
        {
            $inputs['password'] = $request->password;
        }
        
        $request->merge($inputs);

        return $next($request);
    }
}
