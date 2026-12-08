<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class JwtAuthenticateOptional
{
    public function __construct(private readonly JwtService $jwt) {}

    /**
     * Coba kenali user dari JWT bila ada, tetapi jangan hentikan request
     * ketika token tidak ada/tidak valid. Dipakai agar navigasi web bisa
     * menampilkan status login.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken() ?: $request->cookie(config('jwt.cookie'));

        if (filled($token)) {
            try {
                $payload = $this->jwt->decode($token);
                $user = User::find($payload->sub ?? null);

                if ($user) {
                    Auth::setUser($user);
                    $request->setUserResolver(fn () => $user);
                }
            } catch (\Throwable) {
                // Abaikan token tidak valid pada halaman publik.
            }
        }

        return $next($request);
    }
}
