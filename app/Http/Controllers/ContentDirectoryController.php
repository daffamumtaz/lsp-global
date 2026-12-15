<?php

namespace App\Http\Controllers;

use App\Models\Tuk;
use App\Services\ContentDirectoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContentDirectoryController extends Controller
{
    public function show(Request $request, ContentDirectoryService $directory): JsonResponse
    {
        return response()->json($directory->directory($request->getSchemeAndHttpHost()));
    }

    /**
     * @return array<string, mixed>
     */
    public static function tukEntry(Tuk $tuk): array
    {
        return ContentDirectoryService::tukEntry($tuk);
    }
}
