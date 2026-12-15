<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicSiteDataService;
use Illuminate\View\View;

class AboutController extends Controller
{
    public function index(PublicSiteDataService $siteData): View
    {
        $landing = $siteData->landing();

        return view('public.about', [
            'landing' => $landing,
            'sections' => $landing['sections'] ?? [],
            'content' => $siteData->profile(),
            'organizationNodes' => $siteData->organization(),
        ]);
    }

    public function organization(PublicSiteDataService $siteData): View
    {
        return view('public.organization', [
            'landing' => $siteData->landingSafe(),
            'organizationNodes' => $siteData->organization(),
        ]);
    }
}
