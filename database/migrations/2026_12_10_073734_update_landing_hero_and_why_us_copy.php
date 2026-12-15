<?php

use App\Models\SitePage;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $defaults = SitePage::defaultContent();

        foreach (SitePage::query()->where('kind', 'landing')->get() as $page) {
            $content = $page->landingContent();
            $content['hero']['hook'] = $defaults['hero']['hook'];
            $content['hero']['description'] = $defaults['hero']['description'];
            $content['why_us']['hook'] = $defaults['why_us']['hook'];
            $content['why_us']['description'] = $defaults['why_us']['description'];
            $content['why_us']['features'] = $defaults['why_us']['features'];

            SitePage::withoutEvents(static fn () => $page->update(['content' => $content]));
        }
    }

    public function down(): void {}
};
