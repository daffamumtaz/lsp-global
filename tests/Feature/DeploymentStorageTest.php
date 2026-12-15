<?php

namespace Tests\Feature;

use App\Services\PublicSiteDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class DeploymentStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_absolute_media_urls_follow_the_configured_scheme(): void
    {
        URL::forceScheme('https');

        $landing = app(PublicSiteDataService::class)->landing();

        $this->assertStringStartsWith('https://', $landing['hero']['video_url']);
    }
}
