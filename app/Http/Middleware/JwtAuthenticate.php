<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class JwtAuthenticate
{
    public function __construct(private readonly JwtService $jwt) {}

    /**
     * Wajibkan JWT yang valid. Token dibaca dari header Authorization
     * (untuk API) atau cookie HttpOnly (untuk halaman web).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken() ?: $request->cookie(config('jwt.cookie'));

        if (blank($token)) {
            return $this->unauthorized($request, 'Token tidak ditemukan. Silakan login terlebih dahulu.');
        }

        try {
            $payload = $this->jwt->decode($token);
        } catch (\Throwable $e) {
            return $this->unauthorized($request, 'Token tidak valid atau sudah kedaluwarsa.');
        }

        $user = User::find($payload->sub ?? null);

        if (! $user) {
            return $this->unauthorized($request, 'Pengguna pemilik token tidak ditemukan.');
        }

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }

    private function unauthorized(Request $request, string $message): Response
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => $message], 401);
        }

        return redirect()->route('login')->with('error', $message);
    }
}
