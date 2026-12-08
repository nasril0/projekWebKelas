<?php

namespace App\Services;

use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use RuntimeException;

class JwtService
{
    /**
     * Buat token JWT baru untuk user.
     */
    public function issue(User $user): string
    {
        $now = time();

        $payload = [
            'iss' => (string) config('jwt.issuer'),
            'sub' => $user->id,
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + (int) config('jwt.ttl'),
            'jti' => bin2hex(random_bytes(16)),
        ];

        return JWT::encode($payload, $this->secret(), 'HS256');
    }

    /**
     * Decode dan verifikasi token JWT.
     *
     * @throws \Throwable jika token tidak valid atau kedaluwarsa
     */
    public function decode(string $token): object
    {
        return JWT::decode($token, new Key($this->secret(), 'HS256'));
    }

    private function secret(): string
    {
        $secret = config('jwt.secret');

        if (blank($secret)) {
            throw new RuntimeException(
                'JWT_SECRET belum diatur. Jalankan "php artisan jwt:secret".'
            );
        }

        return $secret;
    }
}
