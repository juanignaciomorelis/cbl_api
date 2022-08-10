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

        array_walk_recursive($inputs, function (&$inputs) {

            $inputs = (is_string($inputs)) ? preg_replace('/>|\(|<|\(|\"|\'+/', '', $inputs) : $inputs;
        });
        
        $request->merge($inputs);
    
        return $next($request);
    }
}
