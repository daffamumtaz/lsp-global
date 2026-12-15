<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\ContentDirectoryService;
use App\Services\PublicSiteDataService;
use App\Support\PartnerCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request, PublicSiteDataService $siteData, ContentDirectoryService $directoryService): View
    {
        $landing = $siteData->landing();
        $directory = $directoryService->directory($request->getSchemeAndHttpHost())['data'];
        $schemes = $directory['schemes'] ?? [];

        $highlightedIds = $landing['highlighted_scheme_ids'] ?? [];
        if ($highlightedIds !== []) {
            $byId = collect($schemes)->keyBy('id');
            $highlights = collect($highlightedIds)
                ->map(static fn (string $id): ?array => $byId->get($id))
                ->filter()
                ->take(6)
                ->values()
                ->all();
        } else {
            $highlights = array_slice($schemes, 0, 6);
        }

        $partners = array_values(array_filter(
            PartnerCatalog::normalize($landing['partners'] ?? []),
            static fn (array $partner): bool => filled($partner['logo_url']),
        ));

        return view('public.home', [
            'landing' => $landing,
            'highlights' => $highlights,
            'partners' => $partners,
        ]);
    }
}
