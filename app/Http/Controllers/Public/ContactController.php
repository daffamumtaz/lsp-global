<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Rules\ValidTurnstile;
use App\Services\PublicSiteDataService;
use App\Services\TurnstileVerifier;
use App\Support\ContactInfo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function __invoke(PublicSiteDataService $siteData): View
    {
        $landing = $siteData->landing();
        $identity = $landing['identity'] ?? [];

        return view('public.contact', [
            'landing' => $landing,
            'identity' => $identity,
            'sections' => $landing['sections'] ?? [],
            'socialLinks' => $landing['social_links'] ?? [],
            'contactInfo' => ContactInfo::fromIdentity($identity),
        ]);
    }

    public function verify(Request $request, TurnstileVerifier $turnstile): JsonResponse
    {
        $request->validate([
            'cf-turnstile-response' => [
                'bail',
                Rule::requiredIf($turnstile->isRequired()),
                'nullable',
                'string',
                'max:2048',
                new ValidTurnstile($request->ip()),
            ],
        ]);

        return response()->json(['ok' => true]);
    }
}
