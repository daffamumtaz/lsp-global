<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\SingleSession;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceSingleSession
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! SingleSession::isValid($user, $request)) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson() || $request->hasHeader('X-Livewire')) {
                return response()->json([
                    'message' => 'Sesi Anda berakhir karena akun ini masuk di perangkat lain.',
                ], 401);
            }

            return redirect()->to(Filament::getPanel('admin')->getLoginUrl())
                ->with('single_session_kicked', true)
                ->with('status', 'Sesi Anda berakhir karena akun ini masuk di perangkat lain.');
        }

        return $next($request);
    }
}
