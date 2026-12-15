<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SingleSession
{
    public const string SESSION_KEY = '_single_session_token';

    public static function cacheKey(int|string $userId): string
    {
        return 'auth:single-session:'.$userId;
    }

    public static function claim(User $user, ?Request $request = null): void
    {
        $request ??= request();
        if (! $request->hasSession()) {
            return;
        }

        $token = Str::random(40);
        $request->session()->put(self::SESSION_KEY, $token);
        Cache::forever(self::cacheKey($user->getAuthIdentifier()), $token);

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->getAuthIdentifier())
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }
    }

    public static function release(User $user, ?Request $request = null): void
    {
        $request ??= request();
        $sessionToken = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;
        $activeToken = Cache::get(self::cacheKey($user->getAuthIdentifier()));

        if (is_string($sessionToken) && is_string($activeToken) && hash_equals($activeToken, $sessionToken)) {
            Cache::forget(self::cacheKey($user->getAuthIdentifier()));
        }
    }

    public static function isValid(User $user, Request $request): bool
    {
        $activeToken = Cache::get(self::cacheKey($user->getAuthIdentifier()));
        if (! is_string($activeToken) || $activeToken === '') {
            return true;
        }

        $sessionToken = $request->hasSession() ? $request->session()->get(self::SESSION_KEY) : null;

        return is_string($sessionToken) && hash_equals($activeToken, $sessionToken);
    }
}
