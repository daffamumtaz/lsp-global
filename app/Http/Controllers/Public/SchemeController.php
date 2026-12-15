<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\ContentDirectoryService;
use App\Services\PublicSiteDataService;
use App\Support\ContactInfo;
use App\Support\SchemeCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SchemeController extends Controller
{
    public function index(PublicSiteDataService $siteData): View
    {
        $landing = $siteData->landing();

        return view('public.schemes.index', [
            'landing' => $landing,
            'sections' => $landing['sections'] ?? [],
        ]);
    }

    public function show(Request $request, string $slug, PublicSiteDataService $siteData, ContentDirectoryService $directoryService): View
    {
        $schemes = $directoryService->directory($request->getSchemeAndHttpHost())['data']['schemes'] ?? [];
        $scheme = collect($schemes)->firstWhere('slug', $slug);

        if ($scheme === null) {
            abort(404);
        }

        $availableCategories = SchemeCatalog::categories($schemes);
        $rawQuery = (string) $request->server('QUERY_STRING', '');
        $state = SchemeCatalog::readStateFromQueryString($rawQuery, $availableCategories);
        $listHref = SchemeCatalog::href($state);
        $backHref = $request->query('tampilan') === 'semua'
            ? $listHref.(str_contains($listHref, '?') ? '&' : '?').'tampilan=semua'
            : $listHref;

        $landing = $siteData->landing();
        $identity = $landing['identity'] ?? [];

        return view('public.schemes.show', [
            'landing' => $landing,
            'sections' => $landing['sections'] ?? [],
            'scheme' => $scheme,
            'backHref' => $backHref,
            'registrationUrl' => ContactInfo::registrationUrl($identity, (string) $scheme['name']),
            'documentUrl' => SchemeCatalog::registrationHref($scheme['documentUrl'] ?? null),
        ]);
    }
}
