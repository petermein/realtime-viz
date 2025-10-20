<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $authHeader = $request->header('Authorization');
        
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return response()->json(['error' => 'API token required'], 401);
        }
        
        $token = substr($authHeader, 7); // Remove 'Bearer ' prefix
        
        $tenant = Tenant::where('api_token', $token)->first();
        
        if (!$tenant) {
            return response()->json(['error' => 'Invalid API token'], 401);
        }
        
        // Add tenant to request for use in controllers
        $request->merge(['tenant' => $tenant]);
        
        return $next($request);
    }
}
