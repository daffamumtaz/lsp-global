<?php

namespace Tests;

use App\Services\ContentDirectoryService;
use App\Services\ProcessQueryService;
use App\Services\PublicSiteDataService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;

abstract class TestCase extends BaseTestCase
{
    /**
     * @param  array<string, mixed>  $payload
     */
    protected function jsonData(array $payload): TestResponse
    {
        return TestResponse::fromBaseResponse(response()->json($payload));
    }

    protected function directoryJson(string $origin = 'http://localhost'): TestResponse
    {
        return $this->jsonData(app(ContentDirectoryService::class)->directory($origin));
    }

    protected function landingJson(): TestResponse
    {
        return $this->jsonData(['data' => app(PublicSiteDataService::class)->landing()]);
    }

    protected function profileJson(): TestResponse
    {
        return $this->jsonData(['data' => app(PublicSiteDataService::class)->profile()]);
    }

    protected function informationJson(): TestResponse
    {
        return $this->jsonData(['data' => app(PublicSiteDataService::class)->information()]);
    }

    protected function organizationJson(): TestResponse
    {
        return $this->jsonData(['data' => app(PublicSiteDataService::class)->organization()]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function processGraph(string $slug, bool $preview = false): array
    {
        return app(ProcessQueryService::class)->graph($slug, $preview);
    }
}
