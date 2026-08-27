<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockBannedUsers
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
            // إذا المستخدم مسجل دخول عبر Sanctum
            if (auth()->check() && auth()->user()->blocked) {
                return response()->json([
                    'message' => 'Your account is banned.',
                ], 403);
            }
    
            return $next($request);
        
    
    }
}
