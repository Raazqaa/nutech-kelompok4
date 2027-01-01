<?php

namespace App\Services;

use App\Models\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use UnexpectedValueException;

class TokenService
{
    private const ALGORITHM = 'HS256';

    public function issue(User $user): string
    {
        $now = time();

        return JWT::encode([
            'iss' => config('jwt.issuer'),
            'sub' => (string) $user->id,
            'iat' => $now,
            'exp' => $now + config('jwt.ttl'),
        ], config('jwt.secret'), self::ALGORITHM);
    }

    /**
     * ID user dari token yang valid.
     *
     * @throws UnexpectedValueException|\DomainException|\InvalidArgumentException
     */
    public function userId(string $token): int
    {
        $claims = JWT::decode($token, new Key(config('jwt.secret'), self::ALGORITHM));

        if (($claims->iss ?? null) !== config('jwt.issuer')) {
            throw new UnexpectedValueException('Penerbit token tidak dikenal.');
        }

        return (int) $claims->sub;
    }
}
