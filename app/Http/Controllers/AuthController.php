<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Cookie;

class AuthController extends Controller
{
    public function __construct(private readonly JwtService $jwt) {}

    /**
     * Registrasi user baru dan langsung menerbitkan token JWT.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create($validated);

        return $this->respondWithToken($user, 'Registrasi berhasil.', 201);
    }

    /**
     * Login dan terbitkan token JWT.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password salah.'],
            ]);
        }

        return $this->respondWithToken($user, 'Login berhasil.');
    }

    /**
     * Data user pemilik token (dipakai untuk mengecek token masih valid).
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user()->only(['id', 'name', 'email']),
        ]);
    }

    /**
     * Logout: hapus cookie token pada browser.
     */
    public function logout(): JsonResponse
    {
        return response()
            ->json(['message' => 'Logout berhasil.'])
            ->withCookie(cookie()->forget(config('jwt.cookie')));
    }

    private function respondWithToken(User $user, string $message, int $status = 200): JsonResponse
    {
        $token = $this->jwt->issue($user);

        return response()
            ->json([
                'message' => $message,
                'token' => $token,
                'token_type' => 'Bearer',
                'expires_in' => (int) config('jwt.ttl'),
                'user' => $user->only(['id', 'name', 'email']),
            ], $status)
            ->withCookie($this->tokenCookie($token));
    }

    private function tokenCookie(string $token): Cookie
    {
        return cookie(
            name: (string) config('jwt.cookie'),
            value: $token,
            minutes: (int) ceil((int) config('jwt.ttl') / 60),
            path: '/',
            secure: (bool) env('JWT_COOKIE_SECURE', false),
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        );
    }
}
