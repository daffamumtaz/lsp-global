<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\ContentDirectoryService;
use App\Services\ProcessQueryService;
use App\Services\PublicSiteDataService;
use App\Support\DirectoryCatalog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Throwable;

class InformationController extends Controller
{
    public function index(
        Request $request,
        PublicSiteDataService $siteData,
        ContentDirectoryService $directoryService,
        ProcessQueryService $processQuery,
    ): View {
        $landing = $siteData->landing();
        $copy = $siteData->information();
        $directory = $directoryService->directory($request->getSchemeAndHttpHost())['data'] ?? [];
        $tuks = is_array($directory['tuks'] ?? null) ? $directory['tuks'] : [];
        $assessors = is_array($directory['assessors'] ?? null) ? $directory['assessors'] : [];

        return view('public.information', [
            'landing' => $landing,
            'copy' => $copy,
            'tukEntries' => array_map(static fn (array $tuk): array => DirectoryCatalog::tukEntry($tuk), $tuks),
            'assessors' => $assessors,
            'process' => $processQuery->active(),
        ]);
    }

    public function preview(
        Request $request,
        string $slug,
        PublicSiteDataService $siteData,
        ProcessQueryService $processQuery,
    ): Response {
        $landing = $siteData->landingSafe();
        $copy = $siteData->information();
        $validSignature = $request->hasValidSignature(false);

        $process = null;
        $unavailable = true;

        if ($validSignature) {
            try {
                $process = $processQuery->graph($slug, true);
                $unavailable = false;
            } catch (Throwable) {
                $process = null;
                $unavailable = true;
            }
        }

        return response()
            ->view('public.information-preview', [
                'landing' => $landing,
                'copy' => $copy,
                'process' => $process,
                'unavailable' => $unavailable,
            ], $unavailable ? 403 : 200)
            ->header('Cache-Control', 'no-store');
    }
}
