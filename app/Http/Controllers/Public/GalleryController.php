<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicSiteDataService;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function __invoke(PublicSiteDataService $siteData): View
    {
        $landing = $siteData->landing();

        return view('public.gallery', [
            'landing' => $landing,
            'sections' => $landing['sections'] ?? [],
        ]);
    }
}
