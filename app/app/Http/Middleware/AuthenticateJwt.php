<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\TokenService;
use Closure;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;
use UnexpectedValueException;

class AuthenticateJwt
{
    public function __construct(
        private readonly TokenService $tokens,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if ($token === null) {
            return $this->unauthorized('Token tidak ditemukan.');
        }

        try {
            $user = User::find($this->tokens->userId($token));
        } catch (UnexpectedValueException|DomainException|InvalidArgumentException) {
            return $this->unauthorized('Token tidak valid atau kedaluwarsa.');
        }

        if ($user === null) {
            return $this->unauthorized('Token tidak valid atau kedaluwarsa.');
        }

        // Role selalu dibaca dari database, bukan dari isi token.
        Auth::setUser($user);
        $request->setUserResolver(static fn (): User => $user);

        return $next($request);
    }

    private function unauthorized(string $message): Response
    {
        return response()->json(['message' => $message], 401, ['WWW-Authenticate' => 'Bearer']);
    }
}
